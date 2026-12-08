<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasFactory;

    protected $table = 'invoices';

    protected $fillable = [
        'sale_id',
        'invoice_number',
        'invoice_date',
        'patient_name',
        'doctor_name',
        'prescription',
        'prescription_ref',
        'employee_id',
        'employee_name',
        'employee_username',
        'subtotal',
        'total_discount',
        'grand_total',
        'payment_method',
        'amount_received',
        'change_returned',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'datetime',
            'subtotal' => 'float',
            'total_discount' => 'float',
            'grand_total' => 'float',
            'amount_received' => 'float',
            'change_returned' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $invoice): void {
            if (! empty($invoice->invoice_number)) {
                $invoice->invoice_number = strtoupper(trim((string) $invoice->invoice_number));
            }
            if (! $invoice->invoice_date) {
                $invoice->invoice_date = now();
            }
        });
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function toApiArray(?Setting $storeSettings = null): array
    {
        $store = $storeSettings ?? Setting::current();
        $sale = $this->relationLoaded('sale') ? $this->sale : $this->sale()->with('items')->first();
        $items = $sale
            ? $sale->items->map(fn (SaleItem $item) => $item->toApiArray())->values()->all()
            : [];

        $isoDate = $this->invoice_date?->toIso8601String() ?? $this->created_at?->toIso8601String();

        return [
            '_id' => $this->id,
            'id' => $this->id,
            'saleId' => $this->sale_id,
            'invoiceNumber' => $this->invoice_number,
            'invoiceDate' => $isoDate,
            'date' => $isoDate,
            'patientName' => $this->patient_name ?: 'Walk-in Customer',
            'doctorName' => $this->doctor_name ?: 'Self / Counter',
            'prescription' => $this->prescription ?: 'Counter dispensing',
            'prescriptionRef' => $this->prescription_ref ?: 'N/A',
            'employeeId' => $this->employee_id,
            'employeeName' => $this->employee_name ?: 'Staff Pharmacist',
            'employeeUsername' => $this->employee_username ?? '',
            'subtotal' => round((float) $this->subtotal, 2),
            'discount' => round((float) $this->total_discount, 2),
            'totalDiscount' => round((float) $this->total_discount, 2),
            'grandTotal' => round((float) $this->grand_total, 2),
            'finalAmount' => round((float) $this->grand_total, 2),
            'paymentMethod' => $this->payment_method ?: 'Cash',
            'amountReceived' => round((float) $this->amount_received, 2),
            'changeReturned' => round((float) $this->change_returned, 2),
            'status' => $this->status ?: 'Paid',
            'notes' => $this->notes ?? '',
            'items' => $items,
            'store' => [
                'name' => $store->store_name,
                'branchName' => $store->branch_name,
                'tagline' => $store->tagline,
                'address' => $store->address,
                'phone' => $store->phone,
                'email' => $store->email,
                'licenseNumber' => $store->license_number,
                'currency' => $store->currency,
                'currencySymbol' => $store->currency_symbol,
            ],
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
