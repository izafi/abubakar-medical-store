<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleItem extends Model
{
    use HasFactory;

    protected $table = 'sale_items';

    protected $fillable = [
        'sale_id',
        'medicine_id',
        'medicine_code',
        'medicine_name',
        'generic_name',
        'formula',
        'strength',
        'batch_id',
        'batch_code',
        'batch_number',
        'quantity',
        'unit_price',
        'discount_percent',
        'discount_amount',
        'subtotal',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'float',
            'discount_percent' => 'float',
            'discount_amount' => 'float',
            'subtotal' => 'float',
            'total' => 'float',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class, 'batch_id');
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'saleId' => $this->sale_id,
            'medicineDbId' => $this->medicine_id,
            'medicineId' => $this->medicine_code ?: (string) $this->medicine_id,
            'medicineCode' => $this->medicine_code,
            'medicineName' => $this->medicine_name,
            'genericName' => $this->generic_name ?? '',
            'formula' => $this->formula ?? '',
            'strength' => $this->strength ?? '',
            'batchDbId' => $this->batch_id,
            'batchId' => $this->batch_code ?: (string) $this->batch_id,
            'batchCode' => $this->batch_code,
            'batchNumber' => $this->batch_number,
            'quantity' => (int) $this->quantity,
            'unitPrice' => round((float) $this->unit_price, 2),
            'discountPercent' => round((float) $this->discount_percent, 2),
            'discountPercentage' => round((float) $this->discount_percent, 2),
            'discountAmount' => round((float) $this->discount_amount, 2),
            'subtotal' => round((float) $this->subtotal, 2),
            'total' => round((float) $this->total, 2),
            'finalTotal' => round((float) $this->total, 2),
        ];
    }
}
