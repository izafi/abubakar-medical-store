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
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class BatchController extends Controller
{
    protected const SORT_COLUMN_MAP = [
        'expiryDate' => 'expiry_date',
        'expiry_date' => 'expiry_date',
        'manufacturingDate' => 'manufacturing_date',
        'manufacturing_date' => 'manufacturing_date',
        'batchNumber' => 'batch_number',
        'batch_number' => 'batch_number',
        'batchId' => 'batch_id',
        'batch_id' => 'batch_id',
        'quantity' => 'quantity',
        'purchasePrice' => 'purchase_price',
        'purchase_price' => 'purchase_price',
        'sellingPrice' => 'selling_price',
        'selling_price' => 'selling_price',
        'createdAt' => 'created_at',
        'created_at' => 'created_at',
    ];

    /**
     * Resolve a Batch by numeric ID or string batch_id (e.g. BAT-1001).
     */
    protected function findBatch(string|int $identifier, bool $lockForUpdate = false): ?Batch
    {
        $query = Batch::query();
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        if (is_numeric($identifier)) {
            $found = (clone $query)->find((int) $identifier);
            if ($found) {
                return $found;
            }
        }

        return $query->where('batch_id', trim((string) $identifier))->first();
    }

    /**
     * Resolve a Medicine by numeric ID or string medicine_id (e.g. MED-1001).
     */
    protected function findMedicine(string|int $identifier): ?Medicine
    {
        if (is_numeric($identifier)) {
            $med = Medicine::query()->find((int) $identifier);
            if ($med) {
                return $med;
            }
        }

        return Medicine::query()
            ->where('medicine_id', trim((string) $identifier))
            ->first();
    }

    /**
     * Normalize status query filter (supports 'OUT_OF_STOCK', 'out-of-stock', 'Out of Stock', etc.).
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
     * GET /api/v1/batches/near-expiry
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
            'Found '.count($enriched)." batches expiring within {$days} days",
            $enriched
        );
    }

    /**
     * GET /api/v1/batches/expired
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

        return ApiResponse::success(
            'Found '.count($enriched).' expired batches',
            $enriched
        );
    }

    /**
     * GET /api/v1/batches/medicine/{medicineId}
     */
    public function byMedicine(string $medicineId): JsonResponse
    {
        $medicine = $this->findMedicine($medicineId);
        if (! $medicine) {
            return ApiResponse::error('Medicine not found', ['No medicine matches identifier'], 404);
        }

        $batches = Batch::query()
            ->with('medicine')
            ->where(function ($q) use ($medicine): void {
                $q->where('medicine_id', $medicine->id)
                    ->orWhere('medicine_code', $medicine->medicine_id);
            })
            ->orderBy('expiry_date', 'asc')
            ->get();

        $enriched = $batches->map(fn (Batch $b) => $b->toApiArray($medicine))->values()->all();

        return ApiResponse::success('Medicine batches retrieved', $enriched);
    }

    /**
     * GET /api/v1/batches
     */
    public function index(Request $request): JsonResponse
    {
        $medicineParam = $request->query('medicineId') ?? $request->query('medicine_id');
        $statusFilter = $this->normalizeStatusFilter($request->query('status'));
        $queryStr = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));
        $sortByInput = (string) $request->query('sortBy', 'expiryDate');
        $sortOrderInput = strtolower((string) ($request->query('order') ?? $request->query('sortOrder') ?? 'asc'));
        $pageNum = max(1, (int) $request->query('page', 1));
        $limitParam = $request->query('limit');
        $paginateFlag = $request->query('paginate');

        $builder = Batch::query()->with('medicine');

        // 1. Filter by medicine (accepts numeric ID or MED-1001)
        if ($medicineParam !== null && $medicineParam !== '' && strtolower((string) $medicineParam) !== 'all') {
            $med = $this->findMedicine((string) $medicineParam);
            if ($med) {
                $builder->where(function ($q) use ($med): void {
                    $q->where('medicine_id', $med->id)
                        ->orWhere('medicine_code', $med->medicine_id);
                });
            } else {
                $builder->where('medicine_code', trim((string) $medicineParam));
            }
        }

        // 2. Multi-column search (batch fields + parent medicine fields)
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

        // 3. Sorting
        $sortColumn = self::SORT_COLUMN_MAP[$sortByInput] ?? 'expiry_date';
        $sortDir = $sortOrderInput === 'desc' ? 'desc' : 'asc';
        $builder->orderBy($sortColumn, $sortDir);

        $allMatched = $builder->get()->map(fn (Batch $b) => $b->toApiArray());

        // 4. Filter by live computed status (always accurate across midnight boundaries)
        if ($statusFilter !== null) {
            $allMatched = $allMatched->filter(
                fn (array $item) => strcasecmp($item['status'], $statusFilter) === 0
            )->values();
        }

        $total = $allMatched->count();
        $isPaginated = $limitParam !== null && $limitParam !== 'all' && (int) $limitParam > 0;
        $limitNum = $isPaginated ? (int) $limitParam : 0;

        $sliced = $limitNum > 0
            ? $allMatched->slice(($pageNum - 1) * $limitNum, $limitNum)->values()->all()
            : $allMatched->values()->all();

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
            return ApiResponse::success('Batches retrieved successfully', [
                'batches' => $sliced,
                'pagination' => $paginationData,
            ]);
        }

        return ApiResponse::success(
            message: 'Batches retrieved successfully',
            data: $sliced,
            statusCode: 200,
            pagination: $paginationData,
            count: count($sliced)
        );
    }

    /**
     * GET /api/v1/batches/{id}
     */
    public function show(string $id): JsonResponse
    {
        $batch = $this->findBatch($id);
        if (! $batch) {
            return ApiResponse::error('Batch not found', ['No batch matches identifier'], 404);
        }

        $batch->load('medicine');

        return ApiResponse::success('Batch details retrieved', $batch->toApiArray());
    }

    /**
     * POST /api/v1/batches
     * If (medicine_id, batch_number) already exists, increments quantity and logs StockHistory ADD;
     * otherwise creates a new Batch and logs StockHistory ADD.
     */
    public function store(Request $request): JsonResponse
    {
        $medicineRef = $request->input('medicineId') ?? $request->input('medicine_id');
        $batchNumber = trim((string) ($request->input('batchNumber') ?? $request->input('batch_number') ?? $request->input('batchNo') ?? ''));
        $mfgInput = $request->input('manufacturingDate') ?? $request->input('manufacturing_date');
        $expInput = $request->input('expiryDate') ?? $request->input('expiry_date');
        $qtyInput = $request->input('quantity');

        if (! $medicineRef || $batchNumber === '' || ! $mfgInput || ! $expInput || $qtyInput === null) {
            return ApiResponse::error(
                'medicineId, batchNumber, manufacturingDate, expiryDate, and quantity are required.',
                ['Missing required batch fields'],
                400
            );
        }

        if (! is_numeric($qtyInput) || (int) $qtyInput < 0) {
            return ApiResponse::error(
                'Batch quantity cannot be negative.',
                ['Invalid quantity'],
                400
            );
        }

        try {
            $mfgDate = Carbon::parse($mfgInput)->startOfDay();
            $expDate = Carbon::parse($expInput)->startOfDay();
        } catch (Throwable) {
            return ApiResponse::error(
                'Invalid manufacturingDate or expiryDate format.',
                ['Invalid date values'],
                400
            );
        }

        if ($mfgDate->gt($expDate)) {
            return ApiResponse::error(
                'Validation Error: Manufacturing date cannot be after expiry date.',
                ['manufacturingDate > expiryDate'],
                400
            );
        }

        $purchaseInput = $request->input('purchasePrice') ?? $request->input('purchase_price');
        $sellingInput = $request->input('sellingPrice') ?? $request->input('selling_price');

        if ($purchaseInput !== null && (! is_numeric($purchaseInput) || (float) $purchaseInput < 0)) {
            return ApiResponse::error('Purchase price cannot be negative.', ['Invalid purchasePrice'], 400);
        }
        if ($sellingInput !== null && (! is_numeric($sellingInput) || (float) $sellingInput < 0)) {
            return ApiResponse::error('Selling price cannot be negative.', ['Invalid sellingPrice'], 400);
        }

        $medicine = $this->findMedicine((string) $medicineRef);
        if (! $medicine && $request->filled('medicineCode')) {
            $medicine = $this->findMedicine((string) $request->input('medicineCode'));
        }

        $actor = $request->user() ?? Auth::user();
        $actorEmployee = $actor instanceof Employee ? $actor : null;
        $actorId = $actorEmployee?->id;

        if (! $medicine) {
            if ($request->filled('medicineName') || $request->filled('name')) {
                $medCode = trim((string) ($request->input('medicineCode') ?: (str_starts_with((string) $medicineRef, 'MED-') ? $medicineRef : Medicine::generateNextMedicineId())));
                $medName = trim((string) ($request->input('medicineName') ?? $request->input('name')));
                $medicine = Medicine::query()->create([
                    'medicine_id' => $medCode,
                    'name' => $medName,
                    'generic_name' => trim((string) ($request->input('genericName') ?: $medName)),
                    'brand' => trim((string) ($request->input('brand') ?: '')),
                    'formula' => trim((string) ($request->input('formula') ?: '')),
                    'strength' => trim((string) ($request->input('strength') ?: '500mg')),
                    'type' => in_array($request->input('type'), PharmacyConstants::MEDICINE_TYPES, true) ? $request->input('type') : 'Tablet',
                    'category' => trim((string) ($request->input('category') ?: 'General')),
                    'selling_price' => max(0, (float) ($sellingInput ?? 0)),
                    'purchase_price' => max(0, (float) ($purchaseInput ?? 0)),
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);
            } else {
                return ApiResponse::error('Medicine not found', ['No medicine matches identifier'], 404);
            }
        }

        $qty = max(0, (int) $qtyInput);
        $pPrice = $purchaseInput !== null ? max(0, (float) $purchaseInput) : (float) $medicine->purchase_price;
        $sPrice = $sellingInput !== null ? max(0, (float) $sellingInput) : (float) $medicine->selling_price;
        $rack = trim((string) ($request->input('rack') ?: $medicine->rack ?: 'Rack A-1'));
        $shelf = trim((string) ($request->input('shelf') ?: $medicine->shelf ?: 'Shelf 1'));
        $supplier = trim((string) $request->input('supplier', ''));
        $reasonInput = trim((string) $request->input('reason', ''));

        $wasIncremented = false;

        $batch = DB::transaction(function () use (
            $request,
            $medicine,
            $batchNumber,
            $mfgDate,
            $expDate,
            $qty,
            $purchaseInput,
            $sellingInput,
            $pPrice,
            $sPrice,
            $rack,
            $shelf,
            $supplier,
            $reasonInput,
            $actorEmployee,
            $actorId,
            &$wasIncremented
        ): Batch {
            if (! $medicine->is_active && $qty > 0) {
                $medicine->is_active = true;
                $medicine->save();
            }

            $existing = Batch::query()
                ->where('medicine_id', $medicine->id)
                ->where('batch_number', $batchNumber)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $wasIncremented = true;
                $prevQty = (int) $existing->quantity;
                $newQty = $prevQty + $qty;

                $existing->setRelation('medicine', $medicine);
                $existing->quantity = $newQty;
                $existing->manufacturing_date = $mfgDate->toDateString();
                $existing->expiry_date = $expDate->toDateString();

                if ($purchaseInput !== null) {
                    $existing->purchase_price = $pPrice;
                }
                if ($sellingInput !== null) {
                    $existing->selling_price = $sPrice;
                }
                if ($request->filled('rack')) {
                    $existing->rack = $rack;
                }
                if ($request->filled('shelf')) {
                    $existing->shelf = $shelf;
                }
                if ($request->has('supplier')) {
                    $existing->supplier = $supplier;
                }
                $existing->updated_by = $actorId;
                $existing->save();

                StockHistory::record(
                    medicineCode: $medicine->medicine_id,
                    batchCode: $existing->batch_id,
                    previousQuantity: $prevQty,
                    changedQuantity: $qty,
                    newQuantity: $newQty,
                    actionType: 'ADD',
                    actor: $actorEmployee,
                    reason: $reasonInput !== '' ? $reasonInput : "Added stock to existing batch ({$existing->batch_number})"
                );

                return $existing;
            }

            $customBatchId = trim((string) ($request->input('batchId') ?? $request->input('batch_id') ?? ''));
            if ($customBatchId === '' || Batch::query()->where('batch_id', $customBatchId)->exists()) {
                $customBatchId = Batch::generateNextBatchId();
            }

            $created = new Batch([
                'medicine_id' => $medicine->id,
                'medicine_code' => $medicine->medicine_id,
                'batch_id' => $customBatchId,
                'batch_number' => $batchNumber,
                'manufacturing_date' => $mfgDate->toDateString(),
                'expiry_date' => $expDate->toDateString(),
                'purchase_price' => $pPrice,
                'selling_price' => $sPrice,
                'quantity' => $qty,
                'rack' => $rack,
                'shelf' => $shelf,
                'location' => "{$rack}, {$shelf}",
                'supplier' => $supplier,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);
            $created->setRelation('medicine', $medicine);
            $created->save();

            StockHistory::record(
                medicineCode: $medicine->medicine_id,
                batchCode: $created->batch_id,
                previousQuantity: 0,
                changedQuantity: $qty,
                newQuantity: $qty,
                actionType: 'ADD',
                actor: $actorEmployee,
                reason: $reasonInput !== '' ? $reasonInput : "Initial batch receipt ({$created->batch_number})"
            );

            return $created;
        });

        $batch->load('medicine');

        if ($wasIncremented) {
            return ApiResponse::success(
                "Batch '{$batch->batch_number}' stock updated successfully",
                $batch->toApiArray()
            );
        }

        return ApiResponse::created(
            "Batch '{$batch->batch_number}' added successfully",
            $batch->toApiArray()
        );
    }

    /**
     * PUT /api/v1/batches/{id}
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $target = $this->findBatch($id);
        if (! $target) {
            return ApiResponse::error('Batch not found', ['No batch matches identifier'], 404);
        }

        $mfgInput = $request->input('manufacturingDate') ?? $request->input('manufacturing_date');
        $expInput = $request->input('expiryDate') ?? $request->input('expiry_date');

        try {
            $mfgDate = $mfgInput ? Carbon::parse($mfgInput)->startOfDay() : Carbon::parse($target->manufacturing_date)->startOfDay();
            $expDate = $expInput ? Carbon::parse($expInput)->startOfDay() : Carbon::parse($target->expiry_date)->startOfDay();
        } catch (Throwable) {
            return ApiResponse::error(
                'Invalid manufacturingDate or expiryDate format.',
                ['Invalid date values'],
                400
            );
        }

        if ($mfgDate->gt($expDate)) {
            return ApiResponse::error(
                'Validation Error: Manufacturing date cannot be after expiry date.',
                ['manufacturingDate > expiryDate'],
                400
            );
        }

        $newBatchNumber = $request->has('batchNumber') || $request->has('batch_number')
            ? trim((string) ($request->input('batchNumber') ?? $request->input('batch_number')))
            : null;

        if ($newBatchNumber !== null) {
            if ($newBatchNumber === '') {
                return ApiResponse::error('Batch number cannot be empty.', ['Invalid batchNumber'], 400);
            }

            if ($newBatchNumber !== $target->batch_number) {
                $duplicate = Batch::query()
                    ->where('medicine_id', $target->medicine_id)
                    ->where('batch_number', $newBatchNumber)
                    ->where('id', '!=', $target->id)
                    ->exists();

                if ($duplicate) {
                    return ApiResponse::error(
                        "Batch number '{$newBatchNumber}' already exists for this medicine.",
                        ['Duplicate batchNumber'],
                        409
                    );
                }
            }
        }

        if ($request->has('quantity')) {
            $qVal = $request->input('quantity');
            if (! is_numeric($qVal) || (int) $qVal < 0) {
                return ApiResponse::error('Quantity cannot be negative.', ['Invalid quantity'], 400);
            }
        }

        $purchaseKey = $request->has('purchasePrice') ? 'purchasePrice' : ($request->has('purchase_price') ? 'purchase_price' : null);
        if ($purchaseKey !== null) {
            $pVal = $request->input($purchaseKey);
            if (! is_numeric($pVal) || (float) $pVal < 0) {
                return ApiResponse::error('Purchase price cannot be negative.', ['Invalid purchasePrice'], 400);
            }
        }

        $sellingKey = $request->has('sellingPrice') ? 'sellingPrice' : ($request->has('selling_price') ? 'selling_price' : null);
        if ($sellingKey !== null) {
            $sVal = $request->input($sellingKey);
            if (! is_numeric($sVal) || (float) $sVal < 0) {
                return ApiResponse::error('Selling price cannot be negative.', ['Invalid sellingPrice'], 400);
            }
        }

        $actor = $request->user() ?? Auth::user();
        $actorEmployee = $actor instanceof Employee ? $actor : null;

        $updatedBatch = DB::transaction(function () use (
            $request,
            $target,
            $mfgInput,
            $expInput,
            $mfgDate,
            $expDate,
            $newBatchNumber,
            $purchaseKey,
            $sellingKey,
            $actorEmployee
        ): Batch {
            $batch = Batch::query()->with('medicine')->lockForUpdate()->findOrFail($target->id);

            if ($newBatchNumber !== null) {
                $batch->batch_number = $newBatchNumber;
            }
            if ($mfgInput) {
                $batch->manufacturing_date = $mfgDate->toDateString();
            }
            if ($expInput) {
                $batch->expiry_date = $expDate->toDateString();
            }
            if ($purchaseKey !== null) {
                $batch->purchase_price = max(0, (float) $request->input($purchaseKey));
            }
            if ($sellingKey !== null) {
                $batch->selling_price = max(0, (float) $request->input($sellingKey));
            }
            if ($request->has('rack') && trim((string) $request->input('rack')) !== '') {
                $batch->rack = trim((string) $request->input('rack'));
            }
            if ($request->has('shelf') && trim((string) $request->input('shelf')) !== '') {
                $batch->shelf = trim((string) $request->input('shelf'));
            }
            if ($request->has('supplier')) {
                $batch->supplier = trim((string) $request->input('supplier'));
            }

            if ($request->has('quantity')) {
                $prevQty = (int) $batch->quantity;
                $newQty = max(0, (int) $request->input('quantity'));

                if ($newQty !== $prevQty) {
                    StockHistory::record(
                        medicineCode: $batch->medicine_code ?: ($batch->medicine?->medicine_id ?? (string) $batch->medicine_id),
                        batchCode: $batch->batch_id,
                        previousQuantity: $prevQty,
                        changedQuantity: $newQty - $prevQty,
                        newQuantity: $newQty,
                        actionType: 'UPDATE',
                        actor: $actorEmployee,
                        reason: trim((string) $request->input('reason', '')) ?: 'Manual batch quantity correction'
                    );
                    $batch->quantity = $newQty;
                }
            }

            if ($actorEmployee) {
                $batch->updated_by = $actorEmployee->id;
            }

            $batch->save();

            return $batch;
        });

        $updatedBatch->load('medicine');

        return ApiResponse::success(
            "Batch '{$updatedBatch->batch_number}' updated successfully",
            $updatedBatch->toApiArray()
        );
    }

    /**
     * DELETE /api/v1/batches/{id}
     * Admin only. Logs StockHistory REMOVE if quantity > 0 and prevents deletion if referenced by sale_items.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $batch = $this->findBatch($id);
        if (! $batch) {
            return ApiResponse::error('Batch not found', ['No batch matches identifier'], 404);
        }

        if (Schema::hasTable('sale_items') && DB::table('sale_items')->where('batch_id', $batch->id)->exists()) {
            return ApiResponse::error(
                "Cannot delete batch '{$batch->batch_number}' because it is referenced by historical sales invoices.",
                ['Batch has historical sale_items'],
                400
            );
        }

        $actor = $request->user() ?? Auth::user();
        $actorEmployee = $actor instanceof Employee ? $actor : null;
        $batchCode = $batch->batch_id;
        $batchNumber = $batch->batch_number;

        DB::transaction(function () use ($request, $batch, $actorEmployee): void {
            $locked = Batch::query()->lockForUpdate()->find($batch->id);
            if (! $locked) {
                return;
            }

            if ((int) $locked->quantity > 0) {
                StockHistory::record(
                    medicineCode: $locked->medicine_code ?: (string) $locked->medicine_id,
                    batchCode: $locked->batch_id,
                    previousQuantity: (int) $locked->quantity,
                    changedQuantity: -((int) $locked->quantity),
                    newQuantity: 0,
                    actionType: 'REMOVE',
                    actor: $actorEmployee,
                    reason: trim((string) $request->input('reason', '')) ?: 'Batch permanently discarded from stock by Administrator'
                );
            }

            $locked->delete();
        });

        return ApiResponse::success(
            "Batch '{$batchNumber}' deleted successfully from stock",
            [
                'deleted' => true,
                'batchId' => $batchCode,
                'batchNumber' => $batchNumber,
            ]
        );
    }
}
