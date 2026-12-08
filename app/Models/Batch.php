<?php

namespace App\Models;

use App\Constants\PharmacyConstants;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class Batch extends Model
{
    use HasFactory;

    protected $table = 'batches';

    protected $fillable = [
        'medicine_id',
        'medicine_code',
        'batch_id',
        'batch_number',
        'manufacturing_date',
        'expiry_date',
        'purchase_price',
        'selling_price',
        'quantity',
        'rack',
        'shelf',
        'location',
        'status',
        'supplier',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'manufacturing_date' => 'date',
            'expiry_date' => 'date',
            'purchase_price' => 'float',
            'selling_price' => 'float',
            'quantity' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $batch): void {
            if (empty($batch->batch_id)) {
                $batch->batch_id = self::generateNextBatchId();
            }

            if ($batch->manufacturing_date && $batch->expiry_date) {
                $mfg = Carbon::parse($batch->manufacturing_date)->startOfDay();
                $exp = Carbon::parse($batch->expiry_date)->startOfDay();
                if ($mfg->gt($exp)) {
                    throw new InvalidArgumentException('Manufacturing date cannot be later than expiry date.');
                }
            }

            $batch->rack = trim((string) ($batch->rack ?: 'Rack A-1'));
            $batch->shelf = trim((string) ($batch->shelf ?: 'Shelf 1'));
            $batch->location = "{$batch->rack}, {$batch->shelf}";
            $batch->supplier = trim((string) ($batch->supplier ?? ''));
            $batch->quantity = max(0, (int) $batch->quantity);
            $batch->purchase_price = max(0, (float) $batch->purchase_price);
            $batch->selling_price = max(0, (float) $batch->selling_price);

            if (empty($batch->medicine_code) && $batch->medicine_id) {
                $med = $batch->relationLoaded('medicine')
                    ? $batch->medicine
                    : Medicine::query()->select(['id', 'medicine_id', 'min_stock_alert'])->find($batch->medicine_id);

                if ($med) {
                    $batch->medicine_code = $med->medicine_id;
                }
            }

            $settings = Setting::current();
            $nearExpiryDays = (int) ($settings->near_expiry_days ?? 60);

            $minAlert = (int) ($settings->low_stock_threshold ?? 15);
            if ($batch->relationLoaded('medicine') && $batch->medicine) {
                $minAlert = (int) ($batch->medicine->min_stock_alert ?? $minAlert);
            }

            $batch->status = self::computeStatusFor(
                $batch->expiry_date,
                (int) $batch->quantity,
                $minAlert,
                $nearExpiryDays
            );
        });
    }

    /**
     * Generate collision-safe BAT-100X identifier.
     */
    public static function generateNextBatchId(): string
    {
        $base = 1001 + (int) self::query()->count();
        $maxId = (int) self::query()->max('id');
        $nextNum = max($base, 1001 + $maxId);
        $candidate = "BAT-{$nextNum}";

        while (self::query()->where('batch_id', $candidate)->exists()) {
            $nextNum++;
            $candidate = "BAT-{$nextNum}";
        }

        return $candidate;
    }

    /**
     * Compute calendar days until expiry relative to today at 00:00:00.
     */
    public static function daysUntilExpiry(mixed $expiryDate): int
    {
        if (! $expiryDate) {
            return 0;
        }

        $today = now()->startOfDay();
        $exp = Carbon::parse($expiryDate)->startOfDay();

        return (int) $today->diffInDays($exp, false);
    }

    /**
     * Compute the 5 official batch stock statuses:
     * 1. Expired (daysLeft < 0)
     * 2. Out of Stock (qty <= 0)
     * 3. Near Expiry (daysLeft <= nearExpiryDays)
     * 4. Low Stock (qty <= minAlert)
     * 5. In Stock
     */
    public static function computeStatusFor(
        mixed $expiryDate,
        int $quantity,
        ?int $minAlert = null,
        ?int $nearExpiryDays = null
    ): string {
        $settings = Setting::current();
        $effectiveMinAlert = $minAlert ?? (int) ($settings->low_stock_threshold ?? 15);
        $effectiveNearDays = $nearExpiryDays ?? (int) ($settings->near_expiry_days ?? 60);

        $daysLeft = self::daysUntilExpiry($expiryDate);

        if ($daysLeft < 0) {
            return PharmacyConstants::BATCH_STOCK_STATUS['EXPIRED'];
        }
        if ($quantity <= 0) {
            return PharmacyConstants::BATCH_STOCK_STATUS['OUT_OF_STOCK'];
        }
        if ($daysLeft <= $effectiveNearDays) {
            return PharmacyConstants::BATCH_STOCK_STATUS['NEAR_EXPIRY'];
        }
        if ($quantity <= $effectiveMinAlert) {
            return PharmacyConstants::BATCH_STOCK_STATUS['LOW_STOCK'];
        }

        return PharmacyConstants::BATCH_STOCK_STATUS['IN_STOCK'];
    }

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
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
     * Scope to strictly sellable batches (quantity > 0 AND expiry_date >= CURDATE()),
     * ordered by earliest expiry date first (FEFO / FIFO).
     */
    public function scopeSellable(Builder $query): Builder
    {
        return $query
            ->where('quantity', '>', 0)
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->orderBy('expiry_date', 'asc');
    }

    /**
     * Format the Batch record with live computed status and parent Medicine metadata.
     */
    public function toApiArray(?Medicine $parentMedicine = null): array
    {
        $med = $parentMedicine ?? ($this->relationLoaded('medicine') ? $this->medicine : null);
        $settings = Setting::current();

        $minAlert = (int) ($med?->min_stock_alert ?? $settings->low_stock_threshold ?? 15);
        $nearDays = (int) ($settings->near_expiry_days ?? 60);

        $qty = max(0, (int) $this->quantity);
        $daysLeft = self::daysUntilExpiry($this->expiry_date);
        $computedStatus = self::computeStatusFor($this->expiry_date, $qty, $minAlert, $nearDays);

        $rack = $this->rack ?: ($med?->rack ?: 'Rack A-1');
        $shelf = $this->shelf ?: ($med?->shelf ?: 'Shelf 1');

        return [
            '_id' => $this->id,
            'id' => $this->id,
            'batchId' => $this->batch_id,
            'batchNumber' => $this->batch_number,
            'medicineId' => $this->medicine_id,
            'medicineCode' => $med?->medicine_id ?: ($this->medicine_code ?? ''),
            'medicineName' => $med?->name ?? 'Unknown Medicine',
            'genericName' => $med?->generic_name ?? '',
            'brand' => $med?->brand ?? '',
            'formula' => $med?->formula ?? '',
            'strength' => $med?->strength ?? '',
            'type' => $med?->type ?? 'Tablet',
            'category' => $med?->category ?? 'General',
            'minStockAlert' => $minAlert,
            'manufacturingDate' => $this->manufacturing_date?->toDateString(),
            'expiryDate' => $this->expiry_date?->toDateString(),
            'daysUntilExpiry' => $daysLeft,
            'purchasePrice' => round((float) $this->purchase_price, 2),
            'sellingPrice' => round((float) $this->selling_price, 2),
            'quantity' => $qty,
            'availableStock' => $qty,
            'rack' => $rack,
            'shelf' => $shelf,
            'location' => "{$rack}, {$shelf}",
            'status' => $computedStatus,
            'canSell' => $computedStatus !== PharmacyConstants::BATCH_STOCK_STATUS['EXPIRED'] && $qty > 0,
            'supplier' => $this->supplier ?? '',
            'createdBy' => $this->created_by,
            'updatedBy' => $this->updated_by,
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
