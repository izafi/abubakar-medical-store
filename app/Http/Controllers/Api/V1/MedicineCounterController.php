<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Medicine;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicineCounterController extends Controller
{
    protected const SORT_COLUMN_MAP = [
        'name' => 'name',
        'genericName' => 'generic_name',
        'generic_name' => 'generic_name',
        'category' => 'category',
        'type' => 'type',
        'sellingPrice' => 'selling_price',
        'selling_price' => 'selling_price',
        'createdAt' => 'created_at',
        'created_at' => 'created_at',
    ];

    /**
     * Resolve an active Medicine by numeric ID or string medicine_id (e.g. MED-1001)
     * with sellable FEFO batches eager-loaded.
     */
    protected function findMedicineWithSellableBatches(string|int $identifier): ?Medicine
    {
        $query = Medicine::query()->with(['batches' => fn ($q) => $q->sellable()]);

        if (is_numeric($identifier)) {
            $med = (clone $query)->find((int) $identifier);
            if ($med) {
                return $med;
            }
        }

        return $query->where('medicine_id', trim((string) $identifier))->first();
    }

    /**
     * Apply multi-column keyword search across name, generic_name, brand, formula, strength, category, medicine_id.
     */
    protected function applyKeywordSearch(Builder $builder, string $queryStr): void
    {
        if ($queryStr === '') {
            return;
        }

        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $queryStr).'%';

        $builder->where(function (Builder $q) use ($like): void {
            $q->where('name', 'like', $like)
                ->orWhere('generic_name', 'like', $like)
                ->orWhere('brand', 'like', $like)
                ->orWhere('manufacturer', 'like', $like)
                ->orWhere('formula', 'like', $like)
                ->orWhere('strength', 'like', $like)
                ->orWhere('type', 'like', $like)
                ->orWhere('category', 'like', $like)
                ->orWhere('rack', 'like', $like)
                ->orWhere('shelf', 'like', $like)
                ->orWhere('medicine_id', 'like', $like)
                ->orWhereHas('batches', fn (Builder $bq) => $bq->where('batch_number', 'like', $like));
        });
    }

    /**
     * Format a single sellable Batch for POS / Counter selection.
     */
    protected function formatSellableBatch(Batch $batch, ?Medicine $medicine = null): array
    {
        $rack = $batch->rack ?: ($medicine?->rack ?: 'Rack A-1');
        $shelf = $batch->shelf ?: ($medicine?->shelf ?: 'Shelf 1');
        $qty = max(0, (int) $batch->quantity);

        $item = [
            'batchId' => $batch->batch_id,
            'id' => $batch->id,
            'batchNumber' => $batch->batch_number,
            'manufacturingDate' => $batch->manufacturing_date?->toDateString(),
            'expiryDate' => $batch->expiry_date?->toDateString(),
            'daysUntilExpiry' => Batch::daysUntilExpiry($batch->expiry_date),
            'sellingPrice' => round((float) $batch->selling_price, 2),
            'purchasePrice' => round((float) $batch->purchase_price, 2),
            'availableQuantity' => $qty,
            'quantity' => $qty,
            'supplier' => $batch->supplier ?: 'Direct Supplier',
            'rack' => $rack,
            'shelf' => $shelf,
            'location' => "{$rack}, {$shelf}",
        ];

        if ($medicine !== null) {
            $item['medicineName'] = $medicine->name;
            $item['medicineId'] = $medicine->medicine_id;
        }

        return $item;
    }

    /**
     * Format a Medicine model with its eager-loaded FEFO sellable batches and earliest-expiry default batch.
     */
    protected function formatCounterMedicine(Medicine $med): array
    {
        $sellableBatches = $med->relationLoaded('batches') ? $med->batches : collect();
        $availableQuantity = (int) $sellableBatches->sum(fn (Batch $b) => max(0, (int) $b->quantity));
        $lowStockThreshold = (int) ($med->min_stock_alert ?: 15);

        /** @var Batch|null $defaultBatch */
        $defaultBatch = $sellableBatches->first();

        $formattedBatches = $sellableBatches
            ->map(fn (Batch $b) => $this->formatSellableBatch($b))
            ->values()
            ->all();

        $sellingPrice = $defaultBatch
            ? (float) $defaultBatch->selling_price
            : (float) $med->selling_price;

        return [
            '_id' => $med->id,
            'id' => $med->id,
            'medicineId' => $med->medicine_id,
            'name' => $med->name,
            'genericName' => $med->generic_name,
            'brand' => $med->brand ?? '',
            'formula' => $med->formula ?? '',
            'strength' => $med->strength,
            'type' => $med->type,
            'category' => $med->category,
            'usage' => $med->usage ?? '',
            'manufacturer' => $med->manufacturer ?? '',
            'rack' => $defaultBatch?->rack ?: ($med->rack ?: 'Rack A-1'),
            'shelf' => $defaultBatch?->shelf ?: ($med->shelf ?: 'Shelf 1'),
            'sellingPrice' => round($sellingPrice, 2),
            'availableQuantity' => $availableQuantity,
            'availableStock' => $availableQuantity,
            'lowStockWarning' => $availableQuantity <= $lowStockThreshold,
            'hasAvailableStock' => $availableQuantity > 0,
            'batchesCount' => count($formattedBatches),
            'defaultBatch' => $defaultBatch ? $this->formatSellableBatch($defaultBatch) : null,
            'availableBatches' => $formattedBatches,
        ];
    }

    /**
     * GET /api/v1/medicines/counter/catalog
     * Paginated fast catalog with q/search, category, type, page, limit, sortBy, sortOrder.
     */
    public function catalog(Request $request): JsonResponse
    {
        $queryStr = trim((string) ($request->query('q') ?? $request->query('search') ?? ''));
        $category = $request->query('category');
        $type = $request->query('type');
        $pageNum = max(1, (int) $request->query('page', 1));
        $limitNum = max(1, min(100, (int) $request->query('limit', 20)));
        $sortByInput = (string) $request->query('sortBy', 'name');
        $sortOrderInput = strtolower((string) ($request->query('sortOrder') ?? $request->query('order') ?? 'asc'));

        $builder = Medicine::query()
            ->where('is_active', true)
            ->with(['batches' => fn ($q) => $q->sellable()]);

        $this->applyKeywordSearch($builder, $queryStr);

        if ($category !== null && $category !== '' && strtolower((string) $category) !== 'all') {
            $builder->whereRaw('LOWER(category) = ?', [strtolower(trim((string) $category))]);
        }

        if ($type !== null && $type !== '' && strtolower((string) $type) !== 'all') {
            $builder->where('type', trim((string) $type));
        }

        $sortDir = $sortOrderInput === 'desc' ? 'desc' : 'asc';
        $total = (clone $builder)->count();

        if ($sortByInput === 'stock') {
            $medicines = $builder
                ->withSum(['batches as sellable_stock' => fn ($q) => $q->sellable()], 'quantity')
                ->orderByRaw('COALESCE(sellable_stock, 0) '.$sortDir)
                ->skip(($pageNum - 1) * $limitNum)
                ->take($limitNum)
                ->get();
        } else {
            $sortColumn = self::SORT_COLUMN_MAP[$sortByInput] ?? 'name';
            $medicines = $builder
                ->orderBy($sortColumn, $sortDir)
                ->skip(($pageNum - 1) * $limitNum)
                ->take($limitNum)
                ->get();
        }

        $catalogItems = $medicines
            ->map(fn (Medicine $med) => $this->formatCounterMedicine($med))
            ->values()
            ->all();

        $totalPages = max(1, (int) ceil($total / $limitNum));

        return ApiResponse::success('Medicine counter catalog retrieved', [
            'medicines' => $catalogItems,
            'pagination' => [
                'total' => $total,
                'page' => $pageNum,
                'limit' => $limitNum,
                'pages' => $totalPages,
                'hasNextPage' => $pageNum < $totalPages,
                'hasPrevPage' => $pageNum > 1,
            ],
        ]);
    }

    /**
     * GET /api/v1/medicines/search
     * Instant debounced counter search across name, generic_name, brand, formula, strength, category, medicine_id.
     */
    public function search(Request $request): JsonResponse
    {
        $queryStr = trim((string) ($request->query('q') ?? $request->query('query') ?? $request->query('search') ?? ''));
        $limit = min(50, max(1, (int) $request->query('limit', 25)));

        $builder = Medicine::query()
            ->where('is_active', true)
            ->with(['batches' => fn ($q) => $q->sellable()]);

        $this->applyKeywordSearch($builder, $queryStr);

        $medicines = $builder
            ->orderBy('name', 'asc')
            ->limit($limit)
            ->get();

        $counterResults = $medicines
            ->map(fn (Medicine $med) => $this->formatCounterMedicine($med))
            ->values()
            ->all();

        return ApiResponse::success(
            'Found '.count($counterResults)." medicines matching '{$queryStr}'",
            $counterResults
        );
    }

    /**
     * GET /api/v1/medicines/{id}/details
     * Medicine clinical usage + sellable batches + earliest-expiry default batch.
     */
    public function details(string $id): JsonResponse
    {
        $med = $this->findMedicineWithSellableBatches($id);
        if (! $med) {
            return ApiResponse::error('Medicine not found', ['No medicine matches identifier'], 404);
        }

        return ApiResponse::success(
            "Details for medicine '{$med->name}' retrieved",
            $this->formatCounterMedicine($med)
        );
    }

    /**
     * GET /api/v1/medicines/{id}/available-batches
     * All sellable batches for a medicine ordered by expiry_date ASC (FEFO).
     */
    public function availableBatches(string $id): JsonResponse
    {
        $med = $this->findMedicineWithSellableBatches($id);
        if (! $med) {
            return ApiResponse::error('Medicine not found', ['No medicine matches identifier'], 404);
        }

        $batchesData = $med->batches
            ->map(fn (Batch $b) => $this->formatSellableBatch($b, $med))
            ->values()
            ->all();

        return ApiResponse::success(
            'Retrieved '.count($batchesData)." available batches for '{$med->name}'",
            $batchesData
        );
    }
}
