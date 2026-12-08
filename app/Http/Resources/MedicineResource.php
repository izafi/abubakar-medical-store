<?php

namespace App\Http\Resources;

use App\Models\Medicine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Medicine
 */
class MedicineResource extends JsonResource
{
    /**
     * Transform the Medicine model into the exact camelCase API payload.
     */
    public function toArray(Request $request): array
    {
        $availableStock = (int) ($this->getAttribute('computed_available_stock') ?? 0);
        $batchesCount = (int) ($this->getAttribute('computed_batches_count') ?? 0);
        $batches = $this->getAttribute('computed_batches') ?? [];

        return [
            '_id' => $this->id,
            'id' => $this->id,
            'medicineId' => $this->medicine_id,
            'name' => $this->name,
            'genericName' => $this->generic_name,
            'brand' => $this->brand ?? '',
            'formula' => $this->formula ?? '',
            'strength' => $this->strength,
            'type' => $this->type,
            'category' => $this->category,
            'usage' => $this->usage ?? '',
            'manufacturer' => $this->manufacturer ?? '',
            'isActive' => (bool) $this->is_active,
            'sellingPrice' => round((float) $this->selling_price, 2),
            'purchasePrice' => round((float) $this->purchase_price, 2),
            'rack' => $this->rack ?? 'Rack A-1',
            'shelf' => $this->shelf ?? 'Shelf 1',
            'minStockAlert' => (int) ($this->min_stock_alert ?? 15),
            'createdBy' => $this->created_by,
            'updatedBy' => $this->updated_by,
            'availableStock' => $availableStock,
            'totalStock' => $availableStock,
            'batchesCount' => $batchesCount,
            'batches' => $batches,
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
