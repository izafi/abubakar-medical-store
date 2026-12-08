<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Medicine extends Model
{
    use HasFactory;

    protected $table = 'medicines';

    protected $fillable = [
        'medicine_id',
        'name',
        'generic_name',
        'brand',
        'formula',
        'strength',
        'type',
        'category',
        'usage',
        'manufacturer',
        'is_active',
        'selling_price',
        'purchase_price',
        'rack',
        'shelf',
        'min_stock_alert',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'selling_price' => 'float',
            'purchase_price' => 'float',
            'min_stock_alert' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $medicine): void {
            if (empty($medicine->medicine_id)) {
                $medicine->medicine_id = self::generateNextMedicineId();
            }
            if ($medicine->brand === null) {
                $medicine->brand = '';
            }
            if ($medicine->formula === null) {
                $medicine->formula = '';
            }
            if ($medicine->manufacturer === null) {
                $medicine->manufacturer = '';
            }
            if (empty($medicine->rack)) {
                $medicine->rack = 'Rack A-1';
            }
            if (empty($medicine->shelf)) {
                $medicine->shelf = 'Shelf 1';
            }
        });
    }

    /**
     * Generate collision-safe MED-100X catalog identifier.
     */
    public static function generateNextMedicineId(): string
    {
        $base = 1001 + (int) self::query()->count();
        $maxId = (int) self::query()->max('id');
        $nextNum = max($base, 1001 + $maxId);
        $candidate = "MED-{$nextNum}";

        while (self::query()->where('medicine_id', $candidate)->exists()) {
            $nextNum++;
            $candidate = "MED-{$nextNum}";
        }

        return $candidate;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'updated_by');
    }

    /**
     * Relationship to stock Batches.
     */
    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class, 'medicine_id');
    }

    /**
     * Batch-enrich a collection of Medicine models with live batch stock & batch list in 1 query.
     * Never stores batch quantities statically on the medicines table.
     *
     * @param  iterable<int, self>  $medicines
     */
    public static function attachDynamicBatchData(iterable $medicines): void
    {
        $list = is_array($medicines) ? collect($medicines) : collect($medicines);
        if ($list->isEmpty()) {
            return;
        }

        $hasBatchesTable = Schema::hasTable('batches');
        if (! $hasBatchesTable) {
            foreach ($list as $med) {
                $med->setAttribute('computed_available_stock', 0);
                $med->setAttribute('computed_batches_count', 0);
                $med->setAttribute('computed_batches', []);
            }

            return;
        }

        $medIds = $list->pluck('id')->all();

        if (class_exists('App\\Models\\Batch')) {
            $batchModels = app('App\\Models\\Batch')::query()
                ->whereIn('medicine_id', $medIds)
                ->orderBy('expiry_date', 'asc')
                ->get()
                ->groupBy('medicine_id');

            foreach ($list as $med) {
                $group = $batchModels->get($med->id, collect());
                $availableStock = (int) $group->sum(fn ($b) => max(0, (int) $b->quantity));
                $formattedBatches = $group->map(
                    fn ($b) => method_exists($b, 'toApiArray') ? $b->toApiArray($med) : $b->toArray()
                )->values()->all();

                $med->setAttribute('computed_available_stock', $availableStock);
                $med->setAttribute('computed_batches_count', $group->count());
                $med->setAttribute('computed_batches', $formattedBatches);
            }

            return;
        }

        $rawRows = DB::table('batches')
            ->whereIn('medicine_id', $medIds)
            ->orderBy('expiry_date', 'asc')
            ->get()
            ->groupBy('medicine_id');

        foreach ($list as $med) {
            $group = $rawRows->get($med->id, collect());
            $availableStock = (int) $group->sum(fn ($b) => max(0, (int) ($b->quantity ?? 0)));

            $med->setAttribute('computed_available_stock', $availableStock);
            $med->setAttribute('computed_batches_count', $group->count());
            $med->setAttribute('computed_batches', $group->values()->all());
        }
    }
}
