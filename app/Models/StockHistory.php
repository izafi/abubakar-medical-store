<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockHistory extends Model
{
    use HasFactory;

    protected $table = 'stock_histories';

    protected $fillable = [
        'stock_history_id',
        'medicine_id',
        'batch_id',
        'previous_quantity',
        'changed_quantity',
        'new_quantity',
        'action_type',
        'employee_id',
        'employee_name',
        'reason',
        'date_time',
    ];

    protected function casts(): array
    {
        return [
            'previous_quantity' => 'integer',
            'changed_quantity' => 'integer',
            'new_quantity' => 'integer',
            'date_time' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $entry): void {
            if (empty($entry->stock_history_id)) {
                $entry->stock_history_id = self::generateHistoryId();
            }
            if (! $entry->date_time) {
                $entry->date_time = now();
            }
            $entry->employee_id = trim((string) ($entry->employee_id ?: 'STAFF-01'));
            $entry->employee_name = trim((string) ($entry->employee_name ?: 'Staff Pharmacist'));
            $entry->reason = trim((string) ($entry->reason ?? ''));
        });
    }

    /**
     * Generate unique HIST-... audit identifier.
     */
    public static function generateHistoryId(): string
    {
        do {
            $candidate = 'HIST-'.now()->getTimestampMs().'-'.random_int(100, 999);
        } while (self::query()->where('stock_history_id', $candidate)->exists());

        return $candidate;
    }

    /**
     * Convenience helper to record an immutable stock movement audit row.
     */
    public static function record(
        string $medicineCode,
        string $batchCode,
        int $previousQuantity,
        int $changedQuantity,
        int $newQuantity,
        string $actionType,
        ?Employee $actor = null,
        string $reason = ''
    ): self {
        return self::query()->create([
            'stock_history_id' => self::generateHistoryId(),
            'medicine_id' => $medicineCode,
            'batch_id' => $batchCode,
            'previous_quantity' => $previousQuantity,
            'changed_quantity' => $changedQuantity,
            'new_quantity' => $newQuantity,
            'action_type' => $actionType,
            'employee_id' => $actor ? ($actor->username ?: $actor->employee_id) : 'STAFF-01',
            'employee_name' => $actor ? $actor->name : 'Staff Pharmacist',
            'reason' => $reason,
            'date_time' => now(),
        ]);
    }

    public function toApiArray(): array
    {
        $isoDate = $this->date_time?->toIso8601String() ?? $this->created_at?->toIso8601String();

        return [
            '_id' => $this->id,
            'id' => $this->id,
            'stockHistoryId' => $this->stock_history_id,
            'medicineId' => $this->medicine_id,
            'batchId' => $this->batch_id,
            'previousQuantity' => (int) $this->previous_quantity,
            'changedQuantity' => (int) $this->changed_quantity,
            'newQuantity' => (int) $this->new_quantity,
            'actionType' => $this->action_type,
            'employeeId' => $this->employee_id,
            'employeeName' => $this->employee_name,
            'reason' => $this->reason ?? '',
            'dateTime' => $isoDate,
            'timestamp' => $isoDate,
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
        ];
    }
}
