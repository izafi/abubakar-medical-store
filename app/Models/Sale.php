<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Sale extends Model
{
    use HasFactory;

    protected $table = 'sales';

    protected $fillable = [
        'invoice_number',
        'patient_name',
        'doctor_name',
        'prescription',
        'prescription_ref',
        'employee_id',
        'employee_name',
        'employee_username',
        'payment_method',
        'subtotal',
        'total_discount',
        'final_amount',
        'amount_received',
        'change_returned',
        'sale_date_time',
        'status',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'float',
            'total_discount' => 'float',
            'final_amount' => 'float',
            'amount_received' => 'float',
            'change_returned' => 'float',
            'sale_date_time' => 'datetime',
        ];
    }

    /**
     * Generate collision-safe INV-YYYYMMDD-XXXX invoice number.
     */
    public static function generateInvoiceNumber(): string
    {
        $datePrefix = now()->format('Ymd');

        do {
            $suffix = random_int(1000, 9999);
            $candidate = "INV-{$datePrefix}-{$suffix}";
            $exists = self::query()->where('invoice_number', $candidate)->exists()
                || Invoice::query()->where('invoice_number', $candidate)->exists();
        } while ($exists);

        return $candidate;
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class, 'sale_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'sale_id');
    }

    public function toApiArray(): array
    {
        $items = $this->relationLoaded('items')
            ? $this->items->map(fn (SaleItem $item) => $item->toApiArray())->values()->all()
            : [];

        $isoDate = $this->sale_date_time?->toIso8601String() ?? $this->created_at?->toIso8601String();

        return [
            '_id' => $this->id,
            'id' => $this->id,
            'invoiceNumber' => $this->invoice_number,
            'patientName' => $this->patient_name ?: 'Walk-in Customer',
            'doctorName' => $this->doctor_name ?: 'Self / Counter',
            'prescription' => $this->prescription ?: 'Counter dispensing',
            'prescriptionDescription' => $this->prescription ?: 'Counter dispensing',
            'prescriptionRef' => $this->prescription_ref ?: 'N/A',
            'prescriptionReferenceNumber' => $this->prescription_ref ?: 'N/A',
            'employeeId' => $this->employee_id,
            'employeeName' => $this->employee_name ?: 'Staff Pharmacist',
            'employeeUsername' => $this->employee_username ?? '',
            'paymentMethod' => $this->payment_method ?: 'Cash',
            'subtotal' => round((float) $this->subtotal, 2),
            'totalDiscount' => round((float) $this->total_discount, 2),
            'discountAmount' => round((float) $this->total_discount, 2),
            'finalAmount' => round((float) $this->final_amount, 2),
            'grandTotal' => round((float) $this->final_amount, 2),
            'amountReceived' => round((float) $this->amount_received, 2),
            'changeReturned' => round((float) $this->change_returned, 2),
            'saleDateTime' => $isoDate,
            'date' => $isoDate,
            'status' => $this->status ?: 'Completed',
            'idempotencyKey' => $this->idempotency_key,
            'items' => $items,
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
