<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\SaleProcessingException;
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockHistory;
use App\Services\SaleService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SalesController extends Controller
{
    public function __construct(
        protected SaleService $saleService
    ) {}

    /**
     * GET /api/v1/sales
     */
    public function index(Request $request): JsonResponse
    {
        $builder = Sale::query()->with(['items', 'invoice']);
        SalesHistoryController::applySalesFilters($builder, $request);

        $pageNum = max(1, (int) $request->query('page', 1));
        $limitParam = $request->query('limit');
        $paginateFlag = $request->query('paginate');

        $total = (clone $builder)->count();
        $builder->orderByDesc('sale_date_time')->orderByDesc('id');

        $isPaginated = $limitParam !== null && $limitParam !== 'all' && (int) $limitParam > 0;
        $limitNum = $isPaginated ? (int) $limitParam : 0;

        if ($limitNum > 0) {
            $builder->skip(($pageNum - 1) * $limitNum)->take($limitNum);
        }

        $sales = $builder->get()->map(fn (Sale $s) => $s->toApiArray())->values()->all();
        $totalPages = $limitNum > 0 ? max(1, (int) ceil($total / $limitNum)) : 1;

        $paginationData = [
            'total' => $total,
            'page' => $pageNum,
            'limit' => $limitNum > 0 ? $limitNum : $total,
            'pages' => $totalPages,
            'hasNextPage' => $pageNum < $totalPages,
            'hasPrevPage' => $pageNum > 1,
        ];

        if ($paginateFlag === 'true' || $paginateFlag === true) {
            return ApiResponse::success('Sales history retrieved', [
                'sales' => $sales,
                'pagination' => $paginationData,
            ]);
        }

        return ApiResponse::success(
            message: 'Sales history retrieved',
            data: $sales,
            statusCode: 200,
            pagination: $paginationData,
            count: count($sales)
        );
    }

    /**
     * GET /api/v1/sales/today
     */
    public function today(): JsonResponse
    {
        $todayStart = now()->startOfDay();
        $sales = Sale::query()
            ->with(['items', 'invoice'])
            ->where('sale_date_time', '>=', $todayStart)
            ->orderByDesc('sale_date_time')
            ->orderByDesc('id')
            ->get();

        $totalRevenue = round((float) $sales->sum('final_amount'), 2);
        $mapped = $sales->map(fn (Sale $s) => $s->toApiArray())->values()->all();

        return ApiResponse::success("Today's sales retrieved successfully", [
            'count' => count($mapped),
            'totalRevenue' => $totalRevenue,
            'sales' => $mapped,
        ]);
    }

    /**
     * GET /api/v1/sales/summary
     */
    public function summary(): JsonResponse
    {
        $allSales = Sale::query()->get();
        $todayStart = now()->startOfDay();

        $totalRevenue = 0.0;
        $todayRevenue = 0.0;
        $totalDiscountGiven = 0.0;
        $todaySalesCount = 0;
        $cashSalesCount = 0;
        $cardSalesCount = 0;
        $jazzCashSalesCount = 0;
        $easyPaisaSalesCount = 0;
        $bankTransferSalesCount = 0;

        foreach ($allSales as $sale) {
            $amt = (float) $sale->final_amount;
            $disc = (float) $sale->total_discount;

            $totalRevenue += $amt;
            $totalDiscountGiven += $disc;

            if ($sale->sale_date_time && $sale->sale_date_time->gte($todayStart)) {
                $todaySalesCount++;
                $todayRevenue += $amt;
            }

            match ($sale->payment_method) {
                'Card' => $cardSalesCount++,
                'JazzCash' => $jazzCashSalesCount++,
                'EasyPaisa' => $easyPaisaSalesCount++,
                'Bank Transfer' => $bankTransferSalesCount++,
                default => $cashSalesCount++,
            };
        }

        $totalCount = $allSales->count();
        $avgOrderValue = $totalCount > 0 ? round($totalRevenue / $totalCount, 2) : 0.0;

        return ApiResponse::success('Sales summary analytics computed', [
            'totalSalesCount' => $totalCount,
            'todaySalesCount' => $todaySalesCount,
            'totalRevenue' => round($totalRevenue, 2),
            'todayRevenue' => round($todayRevenue, 2),
            'totalDiscountGiven' => round($totalDiscountGiven, 2),
            'averageOrderValue' => $avgOrderValue,
            'paymentMethods' => [
                'cash' => $cashSalesCount,
                'card' => $cardSalesCount,
                'jazzcash' => $jazzCashSalesCount,
                'easypaisa' => $easyPaisaSalesCount,
                'bankTransfer' => $bankTransferSalesCount,
            ],
        ]);
    }

    /**
     * GET /api/v1/sales/{id}
     */
    public function show(string $id): JsonResponse
    {
        $query = Sale::query()->with(['items', 'invoice']);
        $sale = is_numeric($id) ? (clone $query)->find((int) $id) : null;

        if (! $sale) {
            $sale = $query->where('invoice_number', strtoupper(trim($id)))->first();
        }

        if (! $sale) {
            return ApiResponse::error('Sale record not found', ['No sale matches identifier'], 404);
        }

        $arr = $sale->toApiArray();
        $arr['saleItems'] = $arr['items'];

        return ApiResponse::success('Sale details retrieved', $arr);
    }

    /**
     * POST /api/v1/sales
     * Create a new sale via centralized SaleService.
     */
    public function store(Request $request): JsonResponse
    {
        /** @var Employee|null $employee */
        $employee = $request->user() ?? Auth::user();
        if (! $employee instanceof Employee) {
            return ApiResponse::error('Authentication required.', ['Unauthenticated'], 401);
        }

        if ($employee->status !== 'Active') {
            return ApiResponse::error(
                'Employee account is inactive. Inactive employees cannot create sales.',
                ['Account is inactive'],
                403
            );
        }

        try {
            $sale = $this->saleService->processSale($request->all(), $employee);

            return ApiResponse::created(
                "Sale completed & Invoice #{$sale->invoice_number} generated",
                $sale->toApiArray()
            );
        } catch (SaleProcessingException $e) {
            return ApiResponse::error($e->getMessage(), $e->errors, $e->statusCode);
        }
    }

    /**
     * POST /api/v1/sales/checkout
     * Mandatory 3-Step Counter Checkout Verification:
     * 1. Patient & Prescription normalization
     * 2. Server-side Hash::check() of employeePassword against authenticated Employee
     * 3. Atomic SaleService::processSale() returning { sale, invoice }
     */
    public function checkout(Request $request): JsonResponse
    {
        /** @var Employee|null $authUser */
        $authUser = $request->user() ?? Auth::user();
        if (! $authUser instanceof Employee) {
            return ApiResponse::error('Authentication required.', ['Unauthenticated'], 401);
        }

        $employee = Employee::query()->find($authUser->id);
        if (! $employee) {
            return ApiResponse::error('Active employee account not found.', ['User not found'], 401);
        }

        if ($employee->status !== 'Active') {
            return ApiResponse::error(
                'Employee account is inactive. Inactive employees cannot authorize checkout.',
                ['Account is inactive'],
                403
            );
        }

        // Step 1: Patient & Prescription Normalization
        $patientSource = $request->input('patientInfo') ?? $request->input('patient') ?? [];
        if (! is_array($patientSource)) {
            $patientSource = [];
        }

        $patientName = trim((string) (
            $patientSource['patientName']
            ?? $patientSource['customerName']
            ?? $request->input('patientName')
            ?? $request->input('customerName')
            ?? ''
        )) ?: 'Walk-in Customer';

        $doctorName = trim((string) (
            $patientSource['doctorName']
            ?? $request->input('doctorName')
            ?? ''
        )) ?: 'Self / Counter';

        $prescription = trim((string) (
            $patientSource['prescription']
            ?? $patientSource['prescriptionDescription']
            ?? $request->input('prescription')
            ?? $request->input('prescriptionDescription')
            ?? ''
        )) ?: 'Counter dispensing';

        $prescriptionRef = trim((string) (
            $patientSource['prescriptionRef']
            ?? $patientSource['prescriptionReferenceNumber']
            ?? $request->input('prescriptionRef')
            ?? $request->input('prescriptionReferenceNumber')
            ?? 'N/A'
        )) ?: 'N/A';

        // Step 2: Server-Side Employee Password Verification (NEVER trust client flags)
        $enteredPassword = (string) ($request->input('employeePassword') ?? $request->input('password') ?? '');
        if ($enteredPassword === '') {
            return ApiResponse::error(
                'Employee authorization password is required for checkout verification.',
                ['employeePassword is required'],
                401
            );
        }

        if (! Hash::check($enteredPassword, $employee->password)) {
            return ApiResponse::error(
                'Employee Verification Failed: Incorrect password entered. Sale aborted and stock has NOT been deducted.',
                ['Invalid authorization password'],
                401
            );
        }

        // Validate cart items
        $items = $request->input('items') ?? $request->input('cartItems');
        if (! is_array($items) || count($items) === 0) {
            return ApiResponse::error(
                'Checkout cart is empty. Add at least one medicine item to complete a sale.',
                ['items array cannot be empty'],
                400
            );
        }

        // Step 3: Execute Atomic SaleService::processSale()
        $salePayload = array_merge($request->all(), [
            'patientName' => $patientName,
            'doctorName' => $doctorName,
            'prescription' => $prescription,
            'prescriptionRef' => $prescriptionRef,
            'items' => $items,
        ]);

        try {
            $sale = $this->saleService->processSale($salePayload, $employee);
            $saleArr = $sale->toApiArray();
            $invoiceArr = $sale->invoice
                ? $sale->invoice->toApiArray()
                : [
                    'invoiceNumber' => $sale->invoice_number,
                    'date' => $saleArr['saleDateTime'],
                    'patientName' => $sale->patient_name,
                    'doctorName' => $sale->doctor_name,
                    'prescription' => $sale->prescription,
                    'prescriptionRef' => $sale->prescription_ref,
                    'employeeName' => $employee->name,
                    'employeeUsername' => $employee->username,
                    'items' => $saleArr['items'],
                    'subtotal' => $saleArr['subtotal'],
                    'totalDiscount' => $saleArr['totalDiscount'],
                    'finalAmount' => $saleArr['finalAmount'],
                    'grandTotal' => $saleArr['finalAmount'],
                    'paymentMethod' => $saleArr['paymentMethod'],
                    'amountReceived' => $saleArr['amountReceived'],
                    'changeReturned' => $saleArr['changeReturned'],
                ];

            return ApiResponse::created(
                "Checkout verified & sale completed. Invoice #{$sale->invoice_number} generated.",
                [
                    'sale' => $saleArr,
                    'invoice' => $invoiceArr,
                ]
            );
        } catch (SaleProcessingException $e) {
            return ApiResponse::error($e->getMessage(), $e->errors, $e->statusCode);
        }
    }

    /**
     * POST /api/v1/sales/return-item
     * Process a customer item return inside a MySQL transaction with lockForUpdate():
     * - Replenishes Batch quantity (+returnQty) and logs StockHistory ('RETURN')
     * - Removes SaleItem on full return or recomputes line totals on partial return
     * - Deletes Invoice & Sale if no items remain, else recomputes Sale & Invoice totals
     */
    public function returnItem(Request $request): JsonResponse
    {
        $invoiceNumber = trim((string) ($request->input('invoiceNumber') ?? $request->input('invoice_number') ?? ''));
        if ($invoiceNumber === '') {
            return ApiResponse::error(
                'Original sales invoice number is required for customer return.',
                ['Missing invoiceNumber'],
                400
            );
        }

        $batchRef = $request->input('batchId') ?? $request->input('batch_id');
        $batchNumber = trim((string) ($request->input('batchNumber') ?? $request->input('batch_number') ?? ''));
        $medicineRef = $request->input('medicineId') ?? $request->input('medicine_id');
        $medicineName = trim((string) ($request->input('medicineName') ?? $request->input('medicine_name') ?? ''));
        $requestedQty = $request->input('quantity');
        $reason = trim((string) $request->input('reason', ''));

        /** @var Employee|null $actor */
        $actor = $request->user() ?? Auth::user();
        $actorEmployee = $actor instanceof Employee ? $actor : null;

        try {
            $result = DB::transaction(function () use (
                $invoiceNumber,
                $batchRef,
                $batchNumber,
                $medicineRef,
                $medicineName,
                $requestedQty,
                $reason,
                $actorEmployee
            ): array {
                $sale = Sale::query()
                    ->where('invoice_number', strtoupper($invoiceNumber))
                    ->lockForUpdate()
                    ->first();

                if (! $sale) {
                    throw new SaleProcessingException(
                        "Invoice #{$invoiceNumber} not found in sales history.",
                        404,
                        ['Invoice not found']
                    );
                }

                $items = SaleItem::query()
                    ->where('sale_id', $sale->id)
                    ->lockForUpdate()
                    ->get();

                $matchedItem = $this->findMatchingSaleItem(
                    $items,
                    $batchNumber,
                    $batchRef,
                    $medicineRef,
                    $medicineName
                );

                if (! $matchedItem) {
                    $invoiceNames = $items->pluck('medicine_name')->implode(', ');
                    $targetLabel = $medicineName !== '' ? $medicineName : ($batchNumber !== '' ? $batchNumber : 'this medicine');

                    throw new SaleProcessingException(
                        "Invoice #{$sale->invoice_number} is for '{$invoiceNames}' and does NOT contain '{$targetLabel}'. Please select the correct invoice.",
                        400,
                        ['Item not found on specified invoice']
                    );
                }

                $maxQty = (int) $matchedItem->quantity;
                $returnQty = $requestedQty !== null && is_numeric($requestedQty)
                    ? max(1, min((int) $requestedQty, $maxQty))
                    : $maxQty;

                // 1. Lock and replenish target Batch
                $targetBatch = Batch::query()
                    ->with('medicine')
                    ->where('id', $matchedItem->batch_id)
                    ->lockForUpdate()
                    ->first();

                if (! $targetBatch && $batchRef) {
                    $targetBatch = Batch::query()
                        ->with('medicine')
                        ->where('batch_id', trim((string) $batchRef))
                        ->lockForUpdate()
                        ->first();
                }

                if ($targetBatch) {
                    $prevQty = (int) $targetBatch->quantity;
                    $newQty = $prevQty + $returnQty;
                    $targetBatch->quantity = $newQty;
                    if ($actorEmployee) {
                        $targetBatch->updated_by = $actorEmployee->id;
                    }
                    $targetBatch->save();

                    StockHistory::record(
                        medicineCode: $targetBatch->medicine_code ?: ($matchedItem->medicine_code ?: (string) $matchedItem->medicine_id),
                        batchCode: $targetBatch->batch_id,
                        previousQuantity: $prevQty,
                        changedQuantity: $returnQty,
                        newQuantity: $newQty,
                        actionType: 'RETURN',
                        actor: $actorEmployee,
                        reason: $reason !== '' ? $reason : "Customer return to stock (Invoice: #{$sale->invoice_number})"
                    );
                }

                // 2. Remove SaleItem on full return or recompute line totals on partial return
                if ($matchedItem->quantity <= $returnQty) {
                    $matchedItem->delete();
                } else {
                    $remainingQty = (int) $matchedItem->quantity - $returnQty;
                    $lineSubtotal = round($remainingQty * (float) $matchedItem->unit_price, 2);
                    $discPct = (float) $matchedItem->discount_percent;
                    $lineDiscount = round($lineSubtotal * ($discPct / 100.0), 2);
                    $lineTotal = round(max(0.0, $lineSubtotal - $lineDiscount), 2);

                    $matchedItem->quantity = $remainingQty;
                    $matchedItem->subtotal = $lineSubtotal;
                    $matchedItem->discount_amount = $lineDiscount;
                    $matchedItem->total = $lineTotal;
                    $matchedItem->save();
                }

                $remainingItems = SaleItem::query()
                    ->where('sale_id', $sale->id)
                    ->get();

                $isEntireSaleRemoved = false;
                $updatedSale = null;

                if ($remainingItems->isEmpty()) {
                    Invoice::query()->where('sale_id', $sale->id)->delete();
                    $invNum = $sale->invoice_number;
                    $sale->delete();
                    $isEntireSaleRemoved = true;
                } else {
                    $invNum = $sale->invoice_number;
                    $newSubtotal = round((float) $remainingItems->sum('subtotal'), 2);
                    $newDiscount = round((float) $remainingItems->sum('discount_amount'), 2);
                    $newGrandTotal = round(max(0.0, $newSubtotal - $newDiscount), 2);

                    $sale->subtotal = $newSubtotal;
                    $sale->total_discount = $newDiscount;
                    $sale->final_amount = $newGrandTotal;
                    $sale->change_returned = round(max(0.0, (float) $sale->amount_received - $newGrandTotal), 2);
                    $sale->save();

                    Invoice::query()
                        ->where('sale_id', $sale->id)
                        ->update([
                            'subtotal' => $sale->subtotal,
                            'total_discount' => $sale->total_discount,
                            'grand_total' => $sale->final_amount,
                            'change_returned' => $sale->change_returned,
                            'updated_at' => now(),
                        ]);

                    $sale->load(['items', 'invoice']);
                    $updatedSale = $sale->toApiArray();
                }

                return [
                    'invoiceNumber' => $invNum,
                    'returnedQuantity' => $returnQty,
                    'isEntireSaleRemoved' => $isEntireSaleRemoved,
                    'updatedSale' => $updatedSale,
                    'updatedBatch' => $targetBatch ? $targetBatch->fresh('medicine')->toApiArray() : null,
                ];
            });

            return ApiResponse::success(
                "Customer return of {$result['returnedQuantity']} units processed successfully. Stock replenished and sales records updated.",
                $result
            );
        } catch (SaleProcessingException $e) {
            return ApiResponse::error($e->getMessage(), $e->errors, $e->statusCode);
        }
    }

    /**
     * Match a SaleItem row by batchNumber, batchId/code, medicineId/code, or medicineName.
     */
    protected function findMatchingSaleItem(
        $items,
        string $batchNumber,
        mixed $batchRef,
        mixed $medicineRef,
        string $medicineName
    ): ?SaleItem {
        $normBatch = strtolower(trim($batchNumber));
        $normBatchRef = strtolower(trim((string) ($batchRef ?? '')));
        $normMedRef = strtolower(trim((string) ($medicineRef ?? '')));

        foreach ($items as $item) {
            /** @var SaleItem $item */
            if ($normBatch !== '' && strtolower(trim($item->batch_number)) === $normBatch) {
                return $item;
            }
            if ($normBatchRef !== '' && (strtolower(trim($item->batch_code)) === $normBatchRef || (string) $item->batch_id === $normBatchRef)) {
                return $item;
            }
        }

        foreach ($items as $item) {
            if ($normMedRef !== '' && (strtolower(trim($item->medicine_code)) === $normMedRef || (string) $item->medicine_id === $normMedRef)) {
                return $item;
            }
        }

        $cleanInputName = $this->normalizeMedicineText($medicineName);
        if ($cleanInputName !== '') {
            foreach ($items as $item) {
                $cleanItemName = $this->normalizeMedicineText($item->medicine_name);
                if ($cleanItemName === $cleanInputName) {
                    return $item;
                }
                $inputTokens = array_values(array_filter(explode(' ', $cleanInputName), fn ($t) => strlen($t) >= 3));
                $itemTokens = array_values(array_filter(explode(' ', $cleanItemName), fn ($t) => strlen($t) >= 3));
                if (! empty($inputTokens) && ! empty($itemTokens) && $inputTokens[0] === $itemTokens[0]) {
                    return $item;
                }
            }
        }

        return null;
    }

    protected function normalizeMedicineText(string $value): string
    {
        $clean = strtolower(preg_replace('/[^a-z0-9]+/i', ' ', $value) ?? '');

        return trim(preg_replace('/\s+/', ' ', $clean) ?? '');
    }
}
