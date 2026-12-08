<?php

namespace App\Http\Controllers\Api\V1;

use App\Constants\PharmacyConstants;
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Employee;
use App\Models\Medicine;
use App\Models\Setting;
use App\Models\StockHistory;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    protected const SORT_COLUMN_MAP = [
        'expiryDate' => 'expiry_date',
        'expiry_date' => 'expiry_date',
        'manufacturingDate' => 'manufacturing_date',
        'manufacturing_date' => 'manufacturing_date',
        'batchNumber' => 'batch_number',
        'batch_number' => 'batch_number',
        'quantity' => 'quantity',
        'purchasePrice' => 'purchase_price',
        'purchase_price' => 'purchase_price',
        'sellingPrice' => 'selling_price',
        'selling_price' => 'selling_price',
        'createdAt' => 'created_at',
        'created_at' => 'created_at',
        'updatedAt' => 'updated_at',
        'updated_at' => 'updated_at',
    ];

    /**
     * Lock and resolve a Batch inside an active DB::transaction() by numeric ID or batch_id (BAT-...).
     */
    protected function lockBatch(string|int $identifier): ?Batch
    {
        if (is_numeric($identifier)) {
            $byId = Batch::query()->with('medicine')->lockForUpdate()->find((int) $identifier);
            if ($byId) {
                return $byId;
            }
        }

        return Batch::query()
            ->with('medicine')
            ->where('batch_id', trim((string) $identifier))
            ->lockForUpdate()
            ->first();
    }

    /**
     * Normalize status filter alias strings.
     */
    protected function normalizeStatusFilter(?string $status): ?string
    {
        if ($status === null) {
            return null;
        }

        $clean = strtolower(trim($status));
        if ($clean === '' || $clean === 'all') {
            return null;
        }

        return match ($clean) {
            'in stock', 'in_stock', 'in-stock' => PharmacyConstants::BATCH_STOCK_STATUS['IN_STOCK'],
            'low stock', 'low_stock', 'low-stock' => PharmacyConstants::BATCH_STOCK_STATUS['LOW_STOCK'],
            'out of stock', 'out_of_stock', 'out-of-stock' => PharmacyConstants::BATCH_STOCK_STATUS['OUT_OF_STOCK'],
            'near expiry', 'near_expiry', 'near-expiry', 'expiring_soon' => PharmacyConstants::BATCH_STOCK_STATUS['NEAR_EXPIRY'],
            'expired' => PharmacyConstants::BATCH_STOCK_STATUS['EXPIRED'],
            default => trim($status),
        };
    }

    /**
     * GET /api/v1/inventory
     */
    public function index(Request $request): JsonResponse
    {
        $statusFilter = $this->normalizeStatusFilter($request->query('status'));
        $category = $request->query('category');
        $queryStr = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));
        $sortByInput = (string) $request->query('sortBy', 'expiryDate');
        $sortOrderInput = strtolower((string) ($request->query('order') ?? $request->query('sortOrder') ?? 'asc'));
        $pageNum = max(1, (int) $request->query('page', 1));
        $limitParam = $request->query('limit');
        $paginateFlag = $request->query('paginate');

        $builder = Batch::query()->with('medicine');

        if ($category !== null && $category !== '' && strtolower((string) $category) !== 'all') {
            $catLower = strtolower(trim((string) $category));
            $builder->whereHas('medicine', function ($mq) use ($catLower): void {
                $mq->whereRaw('LOWER(category) = ?', [$catLower]);
            });
        }

        if ($queryStr !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $queryStr).'%';
            $builder->where(function ($q) use ($like): void {
                $q->where('batch_number', 'like', $like)
                    ->orWhere('batch_id', 'like', $like)
                    ->orWhere('supplier', 'like', $like)
                    ->orWhere('rack', 'like', $like)
                    ->orWhere('shelf', 'like', $like)
                    ->orWhere('location', 'like', $like)
                    ->orWhere('medicine_code', 'like', $like)
                    ->orWhereHas('medicine', function ($mq) use ($like): void {
                        $mq->where('name', 'like', $like)
                            ->orWhere('generic_name', 'like', $like)
                            ->orWhere('brand', 'like', $like)
                            ->orWhere('formula', 'like', $like)
                            ->orWhere('medicine_id', 'like', $like);
                    });
            });
        }

        $sortColumn = self::SORT_COLUMN_MAP[$sortByInput] ?? 'expiry_date';
        $sortDir = $sortOrderInput === 'desc' ? 'desc' : 'asc';
        $builder->orderBy($sortColumn, $sortDir);

        $allItems = $builder->get()->map(fn (Batch $b) => $b->toApiArray());

        if ($statusFilter !== null) {
            $allItems = $allItems->filter(
                fn (array $item) => strcasecmp($item['status'], $statusFilter) === 0
            )->values();
        }

        $total = $allItems->count();
        $isPaginated = $limitParam !== null && $limitParam !== 'all' && (int) $limitParam > 0;
        $limitNum = $isPaginated ? (int) $limitParam : 0;

        $sliced = $limitNum > 0
            ? $allItems->slice(($pageNum - 1) * $limitNum, $limitNum)->values()->all()
            : $allItems->values()->all();

        $totalPages = $limitNum > 0 ? (int) ceil($total / $limitNum) : 1;
        $paginationData = [
            'total' => $total,
            'page' => $pageNum,
            'limit' => $limitNum > 0 ? $limitNum : $total,
            'pages' => max(1, $totalPages),
            'hasNextPage' => $pageNum < $totalPages,
            'hasPrevPage' => $pageNum > 1,
        ];

        if ($paginateFlag === 'true' || $paginateFlag === true) {
            return ApiResponse::success('Inventory retrieved successfully', [
                'inventory' => $sliced,
                'pagination' => $paginationData,
            ]);
        }

        return ApiResponse::success(
            message: 'Inventory retrieved successfully',
            data: $sliced,
            statusCode: 200,
            pagination: $paginationData,
            count: count($sliced)
        );
    }

    /**
     * GET /api/v1/inventory/summary (alias: /api/v1/inventory/dashboard)
     */
    public function summary(): JsonResponse
    {
        $settings = Setting::current();
        $defaultLowThreshold = (int) ($settings->low_stock_threshold ?? 15);
        $nearExpiryDays = (int) ($settings->near_expiry_days ?? 60);

        $batches = Batch::query()->with('medicine')->get();

        $totalStock = 0;
        $availableStock = 0;
        $expiredUnits = 0;
        $totalCostValue = 0.0;
        $totalRetailValue = 0.0;

        $inStockCount = 0;
        $lowStockCount = 0;
        $outOfStockCount = 0;
        $nearExpiryCount = 0;
        $expiredStockCount = 0;

        foreach ($batches as $batch) {
            $qty = max(0, (int) $batch->quantity);
            $daysLeft = Batch::daysUntilExpiry($batch->expiry_date);
            $minAlert = (int) ($batch->medicine?->min_stock_alert ?? $defaultLowThreshold);

            $totalStock += $qty;
            $totalCostValue += ((float) $batch->purchase_price) * $qty;
            $totalRetailValue += ((float) $batch->selling_price) * $qty;

            if ($daysLeft < 0) {
                $expiredStockCount++;
                $expiredUnits += $qty;
            } else {
                if ($qty > 0) {
                    $availableStock += $qty;
                }

                if ($qty <= 0) {
                    $outOfStockCount++;
                } elseif ($daysLeft <= $nearExpiryDays) {
                    $nearExpiryCount++;
                } elseif ($qty <= $minAlert) {
                    $lowStockCount++;
                } else {
                    $inStockCount++;
                }
            }
        }

        $totalMedicines = Medicine::query()->where('is_active', true)->count();

        return ApiResponse::success('Inventory summary computed successfully', [
            'totalMedicines' => $totalMedicines,
            'totalBatches' => $batches->count(),
            'totalStock' => $totalStock,
            'totalStockUnits' => $totalStock,
            'availableStock' => $availableStock,
            'availableStockUnits' => $availableStock,
            'inStockCount' => $inStockCount,
            'lowStockCount' => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
            'nearExpiryCount' => $nearExpiryCount,
            'expiredStockCount' => $expiredStockCount,
            'expiredUnits' => $expiredUnits,
            'totalCostValue' => round($totalCostValue, 2),
            'totalRetailValue' => round($totalRetailValue, 2),
        ]);
    }

    /**
     * GET /api/v1/inventory/low-stock
     */
    public function lowStock(Request $request): JsonResponse
    {
        $settings = Setting::current();
        $threshold = (int) ($request->query('threshold') ?: ($settings->low_stock_threshold ?? 15));
        $today = now()->startOfDay()->toDateString();

        $batches = Batch::query()
            ->with('medicine')
            ->where('quantity', '>', 0)
            ->where('quantity', '<=', $threshold)
            ->whereDate('expiry_date', '>=', $today)
            ->orderBy('quantity', 'asc')
            ->get();

        $enriched = $batches->map(fn (Batch $b) => $b->toApiArray())->values()->all();

        return ApiResponse::success('Found '.count($enriched).' low-stock batches', $enriched);
    }

    /**
     * GET /api/v1/inventory/out-of-stock
     */
    public function outOfStock(): JsonResponse
    {
        $batches = Batch::query()
            ->with('medicine')
            ->where('quantity', '<=', 0)
            ->orderByDesc('updated_at')
            ->get();

        $enriched = $batches->map(fn (Batch $b) => $b->toApiArray())->values()->all();

        return ApiResponse::success('Found '.count($enriched).' out-of-stock batches', $enriched);
    }

    /**
     * GET /api/v1/inventory/near-expiry
     */
    public function nearExpiry(Request $request): JsonResponse
    {
        $settings = Setting::current();
        $days = max(1, (int) ($request->query('days') ?: ($settings->near_expiry_days ?? 60)));
        $today = now()->startOfDay()->toDateString();
        $thresholdDate = now()->startOfDay()->addDays($days)->toDateString();

        $batches = Batch::query()
            ->with('medicine')
            ->whereDate('expiry_date', '>=', $today)
            ->whereDate('expiry_date', '<=', $thresholdDate)
            ->orderBy('expiry_date', 'asc')
            ->get();

        $enriched = $batches->map(fn (Batch $b) => $b->toApiArray())->values()->all();

        return ApiResponse::success(
            'Found '.count($enriched)." batches nearing expiry within {$days} days",
            $enriched
        );
    }

    /**
     * GET /api/v1/inventory/expired
     */
    public function expired(): JsonResponse
    {
        $today = now()->startOfDay()->toDateString();

        $batches = Batch::query()
            ->with('medicine')
            ->whereDate('expiry_date', '<', $today)
            ->orderBy('expiry_date', 'asc')
            ->get();

        $enriched = $batches->map(fn (Batch $b) => $b->toApiArray())->values()->all();

        return ApiResponse::success('Found '.count($enriched).' expired batches', $enriched);
    }

    /**
     * GET /api/v1/inventory/categories
     */
    public function categories(): JsonResponse
    {
        $dbCategories = Medicine::query()
            ->where('is_active', true)
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->map(fn ($c) => trim((string) $c))
            ->filter(fn ($c) => $c !== '')
            ->all();

        $merged = array_values(array_unique(array_merge(
            $dbCategories,
            PharmacyConstants::DEFAULT_THERAPEUTIC_CATEGORIES
        )));

        usort($merged, function (string $a, string $b): int {
            if ($a === 'Other') {
                return 1;
            }
            if ($b === 'Other') {
                return -1;
            }

            return strcasecmp($a, $b);
        });

        return ApiResponse::success('Categories retrieved', $merged);
    }

    /**
     * GET /api/v1/inventory/history (alias: /api/v1/inventory/stock-history)
     */
    public function history(Request $request): JsonResponse
    {
        $medicineId = $request->query('medicineId') ?? $request->query('medicine_id');
        $batchId = $request->query('batchId') ?? $request->query('batch_id');
        $actionType = $request->query('actionType') ?? $request->query('action_type');
        $pageNum = max(1, (int) $request->query('page', 1));
        $limitNum = max(1, min(500, (int) $request->query('limit', 50)));

        $builder = StockHistory::query();

        if ($medicineId !== null && $medicineId !== '' && strtolower((string) $medicineId) !== 'all') {
            $builder->where('medicine_id', trim((string) $medicineId));
        }

        if ($batchId !== null && $batchId !== '' && strtolower((string) $batchId) !== 'all') {
            $resolvedBatchCode = trim((string) $batchId);
            if (is_numeric($resolvedBatchCode)) {
                $foundBatch = Batch::query()->find((int) $resolvedBatchCode);
                if ($foundBatch) {
                    $resolvedBatchCode = $foundBatch->batch_id;
                }
            }
            $builder->where('batch_id', $resolvedBatchCode);
        }

        if ($actionType !== null && $actionType !== '' && strtolower((string) $actionType) !== 'all') {
            $builder->where('action_type', trim((string) $actionType));
        }

        $total = (clone $builder)->count();

        $rows = $builder
            ->orderByDesc('date_time')
            ->orderByDesc('id')
            ->skip(($pageNum - 1) * $limitNum)
            ->take($limitNum)
            ->get();

        $enriched = $this->enrichHistoryCollection($rows);

        return ApiResponse::success('Stock history audit logs retrieved successfully', [
            'history' => $enriched,
            'pagination' => [
                'total' => $total,
                'page' => $pageNum,
                'limit' => $limitNum,
                'pages' => max(1, (int) ceil($total / $limitNum)),
            ],
        ]);
    }

    /**
     * GET /api/v1/inventory/history/{batchId}
     */
    public function historyByBatch(string $batchId): JsonResponse
    {
        $resolvedBatchCode = trim($batchId);
        if (is_numeric($resolvedBatchCode)) {
            $foundBatch = Batch::query()->find((int) $resolvedBatchCode);
            if ($foundBatch) {
                $resolvedBatchCode = $foundBatch->batch_id;
            }
        }

        $rows = StockHistory::query()
            ->where('batch_id', $resolvedBatchCode)
            ->orderByDesc('date_time')
            ->orderByDesc('id')
            ->get();

        return ApiResponse::success(
            "Stock history for batch '{$resolvedBatchCode}' retrieved",
            $this->enrichHistoryCollection($rows)
        );
    }

    /**
     * Attach medicineName and batchNumber lookup fields onto StockHistory API entries.
     */
    protected function enrichHistoryCollection($rows): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $medCodes = $rows->pluck('medicine_id')->filter()->unique()->values()->all();
        $batchCodes = $rows->pluck('batch_id')->filter()->unique()->values()->all();

        $medMap = Medicine::query()
            ->whereIn('medicine_id', $medCodes)
            ->pluck('name', 'medicine_id');

        $batchMap = Batch::query()
            ->whereIn('batch_id', $batchCodes)
            ->pluck('batch_number', 'batch_id');

        return $rows->map(function (StockHistory $h) use ($medMap, $batchMap): array {
            $arr = $h->toApiArray();
            $arr['medicineName'] = $medMap[$h->medicine_id] ?? $h->medicine_id;
            $arr['batchNumber'] = $batchMap[$h->batch_id] ?? $h->batch_id;

            return $arr;
        })->values()->all();
    }

    /**
     * POST /api/v1/inventory/add-stock
     * Atomic stock addition using DB::transaction() + Batch::lockForUpdate().
     */
    public function addStock(Request $request): JsonResponse
    {
        $batchRef = $request->input('batchId') ?? $request->input('batch_id');
        $qtyInput = $request->input('quantity');
        $reason = trim((string) $request->input('reason', ''));

        if (! $batchRef || $qtyInput === null) {
            return ApiResponse::error('batchId and quantity are required', ['Missing fields'], 400);
        }

        if (! is_numeric($qtyInput) || (int) $qtyInput <= 0) {
            return ApiResponse::error(
                'Quantity added must be a positive number greater than 0.',
                ['Invalid quantity'],
                400
            );
        }

        $addQty = (int) $qtyInput;
        $actor = $request->user() ?? Auth::user();
        $actorEmployee = $actor instanceof Employee ? $actor : null;

        $txResult = DB::transaction(function () use ($batchRef, $addQty, $reason, $actorEmployee): ?array {
            $batch = $this->lockBatch((string) $batchRef);
            if (! $batch) {
                return null;
            }

            $previousQuantity = (int) $batch->quantity;
            $newQuantity = $previousQuantity + $addQty;

            $batch->quantity = $newQuantity;
            if ($actorEmployee) {
                $batch->updated_by = $actorEmployee->id;
            }
            $batch->save();

            $history = StockHistory::record(
                medicineCode: $batch->medicine_code ?: ($batch->medicine?->medicine_id ?? (string) $batch->medicine_id),
                batchCode: $batch->batch_id,
                previousQuantity: $previousQuantity,
                changedQuantity: $addQty,
                newQuantity: $newQuantity,
                actionType: 'ADD',
                actor: $actorEmployee,
                reason: $reason !== '' ? $reason : "Added stock receipt (+{$addQty} units)"
            );

            return ['batch' => $batch, 'history' => $history];
        });

        if ($txResult === null) {
            return ApiResponse::error("Batch '{$batchRef}' not found in inventory.", ['Batch not found'], 404);
        }

        /** @var Batch $batch */
        $batch = $txResult['batch'];
        /** @var StockHistory $history */
        $history = $txResult['history'];

        return ApiResponse::success(
            "Successfully added {$addQty} units to batch '{$batch->batch_number}'.",
            [
                'batchId' => $batch->batch_id,
                'batchNumber' => $batch->batch_number,
                'previousQuantity' => $history->previous_quantity,
                'addedQuantity' => $addQty,
                'newQuantity' => $batch->quantity,
                'batch' => $batch->toApiArray(),
                'history' => $history->toApiArray(),
            ]
        );
    }

    /**
     * POST /api/v1/inventory/remove-stock
     * Atomic stock removal using DB::transaction() + Batch::lockForUpdate().
     * Strictly blocks negative stock.
     */
    public function removeStock(Request $request): JsonResponse
    {
        $batchRef = $request->input('batchId') ?? $request->input('batch_id');
        $qtyInput = $request->input('quantity');
        $reason = trim((string) $request->input('reason', ''));

        if (! $batchRef || $qtyInput === null) {
            return ApiResponse::error('batchId and quantity are required', ['Missing fields'], 400);
        }

        if (! is_numeric($qtyInput) || (int) $qtyInput <= 0) {
            return ApiResponse::error(
                'Quantity removed must be a positive number greater than 0.',
                ['Invalid quantity'],
                400
            );
        }

        $removeQty = (int) $qtyInput;
        $actor = $request->user() ?? Auth::user();
        $actorEmployee = $actor instanceof Employee ? $actor : null;

        $txResult = DB::transaction(function () use ($batchRef, $removeQty, $reason, $actorEmployee): array {
            $batch = $this->lockBatch((string) $batchRef);
            if (! $batch) {
                return ['error' => 'not_found'];
            }

            $previousQuantity = (int) $batch->quantity;

            if ($previousQuantity - $removeQty < 0) {
                return [
                    'error' => 'insufficient_stock',
                    'available' => $previousQuantity,
                ];
            }

            $newQuantity = $previousQuantity - $removeQty;
            $batch->quantity = $newQuantity;
            if ($actorEmployee) {
                $batch->updated_by = $actorEmployee->id;
            }
            $batch->save();

            $history = StockHistory::record(
                medicineCode: $batch->medicine_code ?: ($batch->medicine?->medicine_id ?? (string) $batch->medicine_id),
                batchCode: $batch->batch_id,
                previousQuantity: $previousQuantity,
                changedQuantity: -$removeQty,
                newQuantity: $newQuantity,
                actionType: 'REMOVE',
                actor: $actorEmployee,
                reason: $reason !== '' ? $reason : "Stock removal / disposal (-{$removeQty} units)"
            );

            return ['batch' => $batch, 'history' => $history];
        });

        if (($txResult['error'] ?? null) === 'not_found') {
            return ApiResponse::error("Batch '{$batchRef}' not found in inventory.", ['Batch not found'], 404);
        }

        if (($txResult['error'] ?? null) === 'insufficient_stock') {
            $avail = $txResult['available'];

            return ApiResponse::error(
                "Operation Denied: Cannot remove {$removeQty} units. Available stock is only {$avail}. Negative stock is strictly prohibited.",
                ['Negative stock prohibited'],
                400
            );
        }

        /** @var Batch $batch */
        $batch = $txResult['batch'];
        /** @var StockHistory $history */
        $history = $txResult['history'];

        return ApiResponse::success(
            "Successfully removed {$removeQty} units from batch '{$batch->batch_number}'.",
            [
                'batchId' => $batch->batch_id,
                'batchNumber' => $batch->batch_number,
                'previousQuantity' => $history->previous_quantity,
                'removedQuantity' => $removeQty,
                'newQuantity' => $batch->quantity,
                'batch' => $batch->toApiArray(),
                'history' => $history->toApiArray(),
            ]
        );
    }

    /**
     * PUT /api/v1/inventory/update-stock (alias: POST /api/v1/inventory/adjust-stock)
     * Atomic stock set/delta adjustment using DB::transaction() + Batch::lockForUpdate().
     * Strictly blocks negative resulting stock.
     */
    public function updateStock(Request $request): JsonResponse
    {
        $batchRef = $request->input('batchId') ?? $request->input('batch_id');
        $newQuantityInput = $request->input('newQuantity') ?? $request->input('new_quantity');
        $deltaInput = $request->input('delta');
        $quantityInput = $request->input('quantity');
        $reason = trim((string) $request->input('reason', ''));
        $requestedAction = strtoupper(trim((string) $request->input('actionType', '')));

        if (! $batchRef || ($newQuantityInput === null && $deltaInput === null && $quantityInput === null)) {
            return ApiResponse::error(
                'batchId and either newQuantity or delta are required',
                ['Missing fields'],
                400
            );
        }

        $actor = $request->user() ?? Auth::user();
        $actorEmployee = $actor instanceof Employee ? $actor : null;

        $txResult = DB::transaction(function () use (
            $batchRef,
            $newQuantityInput,
            $deltaInput,
            $quantityInput,
            $reason,
            $requestedAction,
            $actorEmployee
        ): array {
            $batch = $this->lockBatch((string) $batchRef);
            if (! $batch) {
                return ['error' => 'not_found'];
            }

            $previousQuantity = (int) $batch->quantity;

            if ($newQuantityInput !== null) {
                if (! is_numeric($newQuantityInput)) {
                    return ['error' => 'invalid_quantity'];
                }
                $targetQty = (int) $newQuantityInput;
                $changedQuantity = $targetQty - $previousQuantity;
                $defaultAction = 'UPDATE';
            } elseif ($deltaInput !== null) {
                if (! is_numeric($deltaInput)) {
                    return ['error' => 'invalid_quantity'];
                }
                $changedQuantity = (int) $deltaInput;
                $targetQty = $previousQuantity + $changedQuantity;
                $defaultAction = $changedQuantity > 0 ? 'ADD' : ($changedQuantity < 0 ? 'REMOVE' : 'UPDATE');
            } else {
                if (! is_numeric($quantityInput)) {
                    return ['error' => 'invalid_quantity'];
                }
                $targetQty = (int) $quantityInput;
                $changedQuantity = $targetQty - $previousQuantity;
                $defaultAction = 'UPDATE';
            }

            if ($targetQty < 0) {
                return [
                    'error' => 'negative_stock',
                    'available' => $previousQuantity,
                ];
            }

            $allowedActions = ['ADD', 'UPDATE', 'REMOVE', 'SALE', 'RETURN'];
            $finalAction = in_array($requestedAction, $allowedActions, true)
                ? $requestedAction
                : $defaultAction;

            $batch->quantity = $targetQty;
            if ($actorEmployee) {
                $batch->updated_by = $actorEmployee->id;
            }
            $batch->save();

            $history = StockHistory::record(
                medicineCode: $batch->medicine_code ?: ($batch->medicine?->medicine_id ?? (string) $batch->medicine_id),
                batchCode: $batch->batch_id,
                previousQuantity: $previousQuantity,
                changedQuantity: $changedQuantity,
                newQuantity: $targetQty,
                actionType: $finalAction,
                actor: $actorEmployee,
                reason: $reason !== '' ? $reason : "Manual stock audit correction ({$previousQuantity} -> {$targetQty})"
            );

            return ['batch' => $batch, 'history' => $history];
        });

        if (($txResult['error'] ?? null) === 'not_found') {
            return ApiResponse::error("Batch '{$batchRef}' not found in inventory.", ['Batch not found'], 404);
        }

        if (($txResult['error'] ?? null) === 'invalid_quantity' || ($txResult['error'] ?? null) === 'negative_stock') {
            return ApiResponse::error('Stock quantity cannot be negative.', ['Negative stock prohibited'], 400);
        }

        /** @var Batch $batch */
        $batch = $txResult['batch'];
        /** @var StockHistory $history */
        $history = $txResult['history'];

        return ApiResponse::success(
            "Successfully updated stock for batch '{$batch->batch_number}' to {$batch->quantity}.",
            [
                'batchId' => $batch->batch_id,
                'batchNumber' => $batch->batch_number,
                'previousQuantity' => $history->previous_quantity,
                'changedQuantity' => $history->changed_quantity,
                'newQuantity' => $batch->quantity,
                'batch' => $batch->toApiArray(),
                'history' => $history->toApiArray(),
            ]
        );
    }
}
