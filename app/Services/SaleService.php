<?php

namespace App\Services;

use App\Exceptions\SaleProcessingException;
use App\Models\Batch;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockHistory;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SaleService
{
    /**
     * Centralized Atomic POS Checkout & Sale Processor.
     *
     * Enforces:
     * - Idempotency-key deduplication
     * - Full MySQL DB::transaction() with row-level Batch::lockForUpdate()
     * - Strict prohibition on expired batches (expiry_date < today)
     * - Strict prohibition on overselling (batch->quantity < qty)
     * - Server-side recalculation of prices, item discounts, order discount, finalAmount & changeReturned
     * - Creation of Sale, SaleItem rows, Invoice, Batch stock deduction, and StockHistory ('SALE')
     *
     * @throws SaleProcessingException
     */
    public function processSale(array $saleData, Employee $user): Sale
    {
        $finalPatient = trim((string) ($saleData['patientName'] ?? $saleData['customerName'] ?? '')) ?: 'Walk-in Customer';
        $finalDoctor = trim((string) ($saleData['doctorName'] ?? '')) ?: 'Self / Counter';
        $finalPrescription = trim((string) (
            $saleData['prescription']
            ?? $saleData['prescriptionDescription']
            ?? ''
        )) ?: 'Counter dispensing';
        $finalPrescriptionRef = trim((string) (
            $saleData['prescriptionRef']
            ?? $saleData['prescriptionReferenceNumber']
            ?? 'N/A'
        )) ?: 'N/A';

        $pmRaw = strtoupper(trim((string) ($saleData['paymentMethod'] ?? 'Cash')));
        if (str_contains($pmRaw, 'JAZZ')) {
            $normalizedPaymentMethod = 'JazzCash';
        } elseif (str_contains($pmRaw, 'EASY') || str_contains($pmRaw, 'PAISA')) {
            $normalizedPaymentMethod = 'EasyPaisa';
        } elseif (str_contains($pmRaw, 'BANK') || str_contains($pmRaw, 'TRANSFER')) {
            $normalizedPaymentMethod = 'Bank Transfer';
        } elseif (str_contains($pmRaw, 'CARD') || str_contains($pmRaw, 'DEBIT') || str_contains($pmRaw, 'CREDIT')) {
            $normalizedPaymentMethod = 'Card';
        } else {
            $normalizedPaymentMethod = 'Cash';
        }

        $items = $saleData['items'] ?? $saleData['cartItems'] ?? null;
        if (! is_array($items) || count($items) === 0) {
            throw new SaleProcessingException(
                'Sales cart is empty. Add at least one medicine item to complete a sale.',
                400,
                ['items array cannot be empty']
            );
        }

        $idempotencyKey = isset($saleData['idempotencyKey']) ? trim((string) $saleData['idempotencyKey']) : '';
        if ($idempotencyKey !== '') {
            $existing = Sale::query()
                ->with(['items', 'invoice'])
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $extraOrderDiscount = max(0.0, (float) ($saleData['orderDiscount'] ?? $saleData['discountAmount'] ?? 0));
        $amountReceivedInput = $saleData['amountReceived'] ?? null;

        return DB::transaction(function () use (
            $items,
            $idempotencyKey,
            $finalPatient,
            $finalDoctor,
            $finalPrescription,
            $finalPrescriptionRef,
            $normalizedPaymentMethod,
            $extraOrderDiscount,
            $amountReceivedInput,
            $user
        ): Sale {
            // Double-check idempotency inside transaction
            if ($idempotencyKey !== '') {
                $existingInTx = Sale::query()
                    ->with(['items', 'invoice'])
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();
                if ($existingInTx) {
                    return $existingInTx;
                }
            }

            $today = now()->startOfDay();
            $resolvedLines = [];
            $calculatedSubtotal = 0.0;
            $calculatedItemDiscounts = 0.0;

            foreach ($items as $item) {
                if (! is_array($item)) {
                    throw new SaleProcessingException('Invalid item format in cart.', 400);
                }

                $targetBatchRef = $item['batchId'] ?? $item['batch_id'] ?? $item['batchDbId'] ?? $item['id'] ?? $item['_id'] ?? null;
                if (! $targetBatchRef) {
                    throw new SaleProcessingException('Every sale item must specify a valid batchId.', 400);
                }

                $qtyRaw = $item['quantity'] ?? null;
                if (! is_numeric($qtyRaw) || (int) $qtyRaw <= 0) {
                    throw new SaleProcessingException(
                        "Quantity for batch '{$targetBatchRef}' must be a positive integer greater than 0.",
                        400
                    );
                }
                $qty = (int) $qtyRaw;

                // Row-level pessimistic lock on Batch to prevent concurrent overselling
                $batch = $this->lockBatchForSale($targetBatchRef, $item['batchNumber'] ?? null);
                if (! $batch) {
                    throw new SaleProcessingException("Batch '{$targetBatchRef}' not found in inventory.", 404);
                }

                $medName = $batch->medicine?->name ?? ($item['medicineName'] ?? 'Medicine');

                // Critical Safety Rule: Never dispense expired batches
                $expiry = Carbon::parse($batch->expiry_date)->startOfDay();
                if ($expiry->lt($today)) {
                    $expStr = $expiry->toDateString();
                    throw new SaleProcessingException(
                        "SAFETY VIOLATION: Batch '{$batch->batch_number}' for '{$medName}' is EXPIRED ({$expStr})! Expired medicines cannot be sold.",
                        400,
                        ['Expired batch blocked from sale']
                    );
                }

                // Critical Stock Rule: Never allow negative / oversold stock
                if ((int) $batch->quantity < $qty) {
                    throw new SaleProcessingException(
                        "Insufficient stock for '{$medName}' (Batch: {$batch->batch_number}). Requested: {$qty}, Available: {$batch->quantity}.",
                        400,
                        ['Insufficient batch quantity']
                    );
                }

                // Server-side price & discount calculation (never trust client totals)
                $unitPrice = (float) $batch->selling_price >= 0
                    ? (float) $batch->selling_price
                    : max(0.0, (float) ($item['unitPrice'] ?? 0));

                $itemSubtotal = round($unitPrice * $qty, 2);
                $discountPercent = min(
                    100.0,
                    max(0.0, (float) ($item['discountPercent'] ?? $item['discountPercentage'] ?? 0))
                );
                $discountAmount = round($itemSubtotal * ($discountPercent / 100.0), 2);
                $itemTotal = round(max(0.0, $itemSubtotal - $discountAmount), 2);

                $calculatedSubtotal += $itemSubtotal;
                $calculatedItemDiscounts += $discountAmount;

                $resolvedLines[] = [
                    'batch' => $batch,
                    'medicine_id' => $batch->medicine_id,
                    'medicine_code' => $batch->medicine_code ?: ($batch->medicine?->medicine_id ?? (string) $batch->medicine_id),
                    'medicine_name' => $medName,
                    'generic_name' => $batch->medicine?->generic_name ?? ($item['genericName'] ?? ''),
                    'formula' => $batch->medicine?->formula ?? ($item['formula'] ?? ''),
                    'strength' => $batch->medicine?->strength ?? ($item['strength'] ?? ''),
                    'batch_id' => $batch->id,
                    'batch_code' => $batch->batch_id,
                    'batch_number' => $batch->batch_number,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'discount_percent' => $discountPercent,
                    'discount_amount' => $discountAmount,
                    'subtotal' => $itemSubtotal,
                    'total' => $itemTotal,
                ];
            }

            $subtotalRounded = round($calculatedSubtotal, 2);
            $totalDiscount = round($calculatedItemDiscounts + $extraOrderDiscount, 2);
            $finalAmount = round(max(0.0, $subtotalRounded - $totalDiscount), 2);
            $received = $amountReceivedInput !== null ? max(0.0, round((float) $amountReceivedInput, 2)) : $finalAmount;
            $changeReturned = round(max(0.0, $received - $finalAmount), 2);

            $invoiceNumber = Sale::generateInvoiceNumber();
            $saleNow = now();
            $employeeCode = $user->employee_id ?: ($user->username ?: (string) $user->id);

            // 1. Create Sale header
            $sale = Sale::query()->create([
                'invoice_number' => $invoiceNumber,
                'patient_name' => $finalPatient,
                'doctor_name' => $finalDoctor,
                'prescription' => $finalPrescription,
                'prescription_ref' => $finalPrescriptionRef,
                'employee_id' => $employeeCode,
                'employee_name' => $user->name ?: 'Staff Pharmacist',
                'employee_username' => $user->username ?? '',
                'payment_method' => $normalizedPaymentMethod,
                'subtotal' => $subtotalRounded,
                'total_discount' => $totalDiscount,
                'final_amount' => $finalAmount,
                'amount_received' => $received,
                'change_returned' => $changeReturned,
                'sale_date_time' => $saleNow,
                'status' => 'Completed',
                'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
            ]);

            // 2. Create SaleItem rows, deduct Batch stock, and log StockHistory ('SALE')
            foreach ($resolvedLines as $line) {
                /** @var Batch $batch */
                $batch = $line['batch'];
                $prevQty = (int) $batch->quantity;
                $newQty = $prevQty - $line['quantity'];

                SaleItem::query()->create([
                    'sale_id' => $sale->id,
                    'medicine_id' => $line['medicine_id'],
                    'medicine_code' => $line['medicine_code'],
                    'medicine_name' => $line['medicine_name'],
                    'generic_name' => $line['generic_name'],
                    'formula' => $line['formula'],
                    'strength' => $line['strength'],
                    'batch_id' => $line['batch_id'],
                    'batch_code' => $line['batch_code'],
                    'batch_number' => $line['batch_number'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount_percent' => $line['discount_percent'],
                    'discount_amount' => $line['discount_amount'],
                    'subtotal' => $line['subtotal'],
                    'total' => $line['total'],
                ]);

                $batch->quantity = $newQty;
                $batch->updated_by = $user->id;
                $batch->save();

                StockHistory::record(
                    medicineCode: $line['medicine_code'],
                    batchCode: $line['batch_code'],
                    previousQuantity: $prevQty,
                    changedQuantity: -$line['quantity'],
                    newQuantity: $newQty,
                    actionType: 'SALE',
                    actor: $user,
                    reason: "Sale dispensed in Invoice #{$invoiceNumber}"
                );
            }

            // 3. Create Official Invoice record
            Invoice::query()->create([
                'sale_id' => $sale->id,
                'invoice_number' => $invoiceNumber,
                'invoice_date' => $saleNow,
                'patient_name' => $sale->patient_name,
                'doctor_name' => $sale->doctor_name,
                'prescription' => $sale->prescription,
                'prescription_ref' => $sale->prescription_ref,
                'employee_id' => $sale->employee_id,
                'employee_name' => $sale->employee_name,
                'employee_username' => $sale->employee_username,
                'subtotal' => $sale->subtotal,
                'total_discount' => $sale->total_discount,
                'grand_total' => $sale->final_amount,
                'payment_method' => $sale->payment_method,
                'amount_received' => $sale->amount_received,
                'change_returned' => $sale->change_returned,
                'status' => 'Paid',
            ]);

            return $sale->load(['items', 'invoice']);
        });
    }

    /**
     * Acquire pessimistic row lock (SELECT ... FOR UPDATE) on target Batch.
     */
    protected function lockBatchForSale(string|int $batchRef, ?string $fallbackBatchNumber = null): ?Batch
    {
        if (is_numeric($batchRef)) {
            $byId = Batch::query()->with('medicine')->where('id', (int) $batchRef)->lockForUpdate()->first();
            if ($byId) {
                return $byId;
            }
        }

        $refStr = trim((string) $batchRef);
        $byCode = Batch::query()->with('medicine')->where('batch_id', $refStr)->lockForUpdate()->first();
        if ($byCode) {
            return $byCode;
        }

        $lookupNum = $fallbackBatchNumber ? trim($fallbackBatchNumber) : $refStr;

        return Batch::query()->with('medicine')->where('batch_number', $lookupNum)->lockForUpdate()->first();
    }
}
