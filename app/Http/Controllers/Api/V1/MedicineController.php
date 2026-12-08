<?php

namespace App\Http\Controllers\Api\V1;

use App\Constants\PharmacyConstants;
use App\Http\Controllers\Controller;
use App\Http\Resources\MedicineResource;
use App\Models\Batch;
use App\Models\Employee;
use App\Models\Medicine;
use App\Models\StockHistory;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MedicineController extends Controller
{
    protected const SORT_COLUMN_MAP = [
        'name' => 'name',
        'genericName' => 'generic_name',
        'generic_name' => 'generic_name',
        'category' => 'category',
        'type' => 'type',
        'sellingPrice' => 'selling_price',
        'selling_price' => 'selling_price',
        'purchasePrice' => 'purchase_price',
        'purchase_price' => 'purchase_price',
        'createdAt' => 'created_at',
        'created_at' => 'created_at',
    ];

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
     * GET /api/v1/medicines/categories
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

        return ApiResponse::success('Medicine categories retrieved', $merged);
    }

    /**
     * GET /api/v1/medicines/types
     */
    public function types(): JsonResponse
    {
        return ApiResponse::success('Medicine dosage types retrieved', PharmacyConstants::MEDICINE_TYPES);
    }

    /**
     * GET /api/v1/medicines/search
     */
    public function search(Request $request): JsonResponse
    {
        $queryStr = trim((string) ($request->query('q') ?? $request->query('query') ?? $request->query('search') ?? ''));
        if ($queryStr === '') {
            return ApiResponse::success('Empty search query returned 0 results', []);
        }

        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $queryStr).'%';

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('generic_name', 'like', $like)
                    ->orWhere('brand', 'like', $like)
                    ->orWhere('formula', 'like', $like)
                    ->orWhere('strength', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('medicine_id', 'like', $like);
            })
            ->orderBy('name', 'asc')
            ->limit(30)
            ->get();

        Medicine::attachDynamicBatchData($medicines);

        $data = MedicineResource::collection($medicines)->resolve($request);

        return ApiResponse::success('Found '.count($data).' matching medicines', $data);
    }

    /**
     * GET /api/v1/medicines
     */
    public function index(Request $request): JsonResponse
    {
        $isActiveParam = $request->query('isActive');
        $category = $request->query('category');
        $type = $request->query('type');
        $queryStr = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));
        $sortByInput = (string) $request->query('sortBy', 'name');
        $sortOrderInput = strtolower((string) ($request->query('order') ?? $request->query('sortOrder') ?? 'asc'));
        $pageNum = max(1, (int) $request->query('page', 1));
        $limitParam = $request->query('limit');
        $paginateFlag = $request->query('paginate');

        $builder = Medicine::query();

        // 1. Active filter (defaults to active-only unless 'all' or 'false')
        if ($isActiveParam === 'all') {
            // No filter
        } elseif ($isActiveParam === 'false' || $isActiveParam === '0') {
            $builder->where('is_active', false);
        } else {
            $builder->where('is_active', true);
        }

        // 2. Category filter (case-insensitive exact match)
        if ($category !== null && $category !== '' && strtolower((string) $category) !== 'all') {
            $builder->whereRaw('LOWER(category) = ?', [strtolower(trim((string) $category))]);
        }

        // 3. Dosage type filter
        if ($type !== null && $type !== '' && strtolower((string) $type) !== 'all') {
            $builder->where('type', trim((string) $type));
        }

        // 4. Multi-column search
        if ($queryStr !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $queryStr).'%';
            $builder->where(function ($q) use ($like): void {
                $q->where('name', 'like', $like)
                    ->orWhere('generic_name', 'like', $like)
                    ->orWhere('brand', 'like', $like)
                    ->orWhere('formula', 'like', $like)
                    ->orWhere('strength', 'like', $like)
                    ->orWhere('category', 'like', $like)
                    ->orWhere('medicine_id', 'like', $like);
            });
        }

        // 5. Sorting
        $sortColumn = self::SORT_COLUMN_MAP[$sortByInput] ?? 'name';
        $sortDir = $sortOrderInput === 'desc' ? 'desc' : 'asc';

        $total = (clone $builder)->count();
        $builder->orderBy($sortColumn, $sortDir);

        // 6. Pagination
        $isPaginated = $limitParam !== null && $limitParam !== 'all' && (int) $limitParam > 0;
        $limitNum = $isPaginated ? (int) $limitParam : 0;

        if ($limitNum > 0) {
            $builder->skip(($pageNum - 1) * $limitNum)->take($limitNum);
        }

        $medicines = $builder->get();
        Medicine::attachDynamicBatchData($medicines);

        $enriched = MedicineResource::collection($medicines)->resolve($request);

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
            return ApiResponse::success('Medicines retrieved successfully', [
                'medicines' => $enriched,
                'pagination' => $paginationData,
            ]);
        }

        return ApiResponse::success(
            message: 'Medicines retrieved successfully',
            data: $enriched,
            statusCode: 200,
            pagination: $paginationData,
            count: count($enriched)
        );
    }

    /**
     * GET /api/v1/medicines/{id}
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $medicine = $this->findMedicine($id);
        if (! $medicine) {
            return ApiResponse::error('Medicine not found', ['No medicine matches identifier'], 404);
        }

        Medicine::attachDynamicBatchData([$medicine]);

        return ApiResponse::success(
            'Medicine details retrieved',
            (new MedicineResource($medicine))->resolve($request)
        );
    }

    /**
     * POST /api/v1/medicines
     */
    public function store(Request $request): JsonResponse
    {
        $name = trim((string) $request->input('name', ''));
        $genericName = trim((string) ($request->input('genericName') ?? $request->input('generic_name') ?? ''));
        $brand = trim((string) $request->input('brand', ''));
        $formula = trim((string) $request->input('formula', ''));
        $strength = trim((string) $request->input('strength', ''));
        $type = trim((string) $request->input('type', 'Tablet'));
        $category = trim((string) $request->input('category', 'General')) ?: 'General';
        $usage = trim((string) $request->input('usage', ''));
        $manufacturer = trim((string) $request->input('manufacturer', ''));
        $sellingPrice = $request->input('sellingPrice') ?? $request->input('selling_price') ?? 0;
        $purchasePrice = $request->input('purchasePrice') ?? $request->input('purchase_price') ?? 0;
        $rack = trim((string) $request->input('rack', 'Rack A-1')) ?: 'Rack A-1';
        $shelf = trim((string) $request->input('shelf', 'Shelf 1')) ?: 'Shelf 1';
        $minStockAlert = $request->input('minStockAlert') ?? $request->input('min_stock_alert') ?? 15;
        $customCode = trim((string) ($request->input('medicineId') ?? $request->input('medicine_id') ?? ''));

        if ($name === '' || $genericName === '' || $strength === '') {
            return ApiResponse::error(
                'Name, genericName, and strength are required fields.',
                ['Missing required medicine fields'],
                400
            );
        }

        if (! in_array($type, PharmacyConstants::MEDICINE_TYPES, true)) {
            return ApiResponse::error(
                "Invalid medicine type '{$type}'. Allowed types: ".implode(', ', PharmacyConstants::MEDICINE_TYPES),
                ['Invalid type'],
                400
            );
        }

        if (! is_numeric($sellingPrice) || (float) $sellingPrice < 0) {
            return ApiResponse::error('Selling price cannot be negative.', ['Invalid sellingPrice'], 400);
        }

        if (! is_numeric($purchasePrice) || (float) $purchasePrice < 0) {
            return ApiResponse::error('Purchase price cannot be negative.', ['Invalid purchasePrice'], 400);
        }

        if ($customCode !== '' && Medicine::query()->where('medicine_id', $customCode)->exists()) {
            return ApiResponse::error(
                "Medicine ID '{$customCode}' is already in use.",
                ['Duplicate medicineId'],
                409
            );
        }

        $initialBatchNumber = trim((string) (
            $request->input('batchNumber')
            ?? $request->input('batch_number')
            ?? $request->input('batchNo')
            ?? ''
        ));
        $initialExpiryDate = $request->input('expiryDate') ?? $request->input('expiry_date');
        $initialMfgDate = $request->input('manufacturingDate')
            ?? $request->input('manufacturing_date')
            ?? now()->toDateString();

        if ($initialBatchNumber !== '' && $initialExpiryDate) {
            try {
                $mfgParsed = Carbon::parse($initialMfgDate)->startOfDay();
                $expParsed = Carbon::parse($initialExpiryDate)->startOfDay();
                if ($mfgParsed->gt($expParsed)) {
                    return ApiResponse::error(
                        'Validation Error: Manufacturing date cannot be after expiry date.',
                        ['manufacturingDate > expiryDate'],
                        400
                    );
                }
            } catch (\Throwable) {
                return ApiResponse::error(
                    'Invalid manufacturingDate or expiryDate format.',
                    ['Invalid date values'],
                    400
                );
            }
        }

        $actor = $request->user() ?? Auth::user();
        $actorId = $actor instanceof Employee ? $actor->id : null;

        $medicine = DB::transaction(function () use (
            $request,
            $customCode,
            $name,
            $genericName,
            $brand,
            $formula,
            $strength,
            $type,
            $category,
            $usage,
            $manufacturer,
            $sellingPrice,
            $purchasePrice,
            $rack,
            $shelf,
            $minStockAlert,
            $initialBatchNumber,
            $initialExpiryDate,
            $initialMfgDate,
            $actor,
            $actorId
        ): Medicine {
            $med = Medicine::query()->create([
                'medicine_id' => $customCode !== '' ? $customCode : Medicine::generateNextMedicineId(),
                'name' => $name,
                'generic_name' => $genericName,
                'brand' => $brand,
                'formula' => $formula,
                'strength' => $strength,
                'type' => $type,
                'category' => $category,
                'usage' => $usage,
                'manufacturer' => $manufacturer,
                'is_active' => true,
                'selling_price' => max(0, (float) $sellingPrice),
                'purchase_price' => max(0, (float) $purchasePrice),
                'rack' => $rack,
                'shelf' => $shelf,
                'min_stock_alert' => max(1, (int) $minStockAlert),
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            $initialQty = $request->input('quantity') ?? $request->input('initialQuantity');

            if ($initialBatchNumber !== '' && $initialExpiryDate && $initialQty !== null) {
                $qtyInt = max(0, (int) $initialQty);

                $batch = Batch::query()->create([
                    'medicine_id' => $med->id,
                    'medicine_code' => $med->medicine_id,
                    'batch_id' => Batch::generateNextBatchId(),
                    'batch_number' => $initialBatchNumber,
                    'manufacturing_date' => $initialMfgDate,
                    'expiry_date' => $initialExpiryDate,
                    'purchase_price' => max(0, (float) $purchasePrice),
                    'selling_price' => max(0, (float) $sellingPrice),
                    'quantity' => $qtyInt,
                    'rack' => $rack,
                    'shelf' => $shelf,
                    'location' => "{$rack}, {$shelf}",
                    'supplier' => trim((string) $request->input('supplier', '')),
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);

                StockHistory::record(
                    medicineCode: $med->medicine_id,
                    batchCode: $batch->batch_id,
                    previousQuantity: 0,
                    changedQuantity: $qtyInt,
                    newQuantity: $qtyInt,
                    actionType: 'ADD',
                    actor: $actor instanceof Employee ? $actor : null,
                    reason: "Initial batch '{$initialBatchNumber}' created with medicine '{$med->name}'"
                );
            }

            return $med;
        });

        Medicine::attachDynamicBatchData([$medicine]);

        return ApiResponse::created(
            "Medicine '{$medicine->name}' created successfully",
            (new MedicineResource($medicine))->resolve($request)
        );
    }

    /**
     * PUT /api/v1/medicines/{id}
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $medicine = $this->findMedicine($id);
        if (! $medicine) {
            return ApiResponse::error('Medicine not found', ['No medicine matches identifier'], 404);
        }

        if ($request->has('name') && trim((string) $request->input('name')) === '') {
            return ApiResponse::error('Medicine name cannot be empty.', ['Invalid name'], 400);
        }

        $genericKey = $request->has('genericName') ? 'genericName' : ($request->has('generic_name') ? 'generic_name' : null);
        if ($genericKey && trim((string) $request->input($genericKey)) === '') {
            return ApiResponse::error('Generic name cannot be empty.', ['Invalid genericName'], 400);
        }

        if ($request->has('type')) {
            $type = trim((string) $request->input('type'));
            if (! in_array($type, PharmacyConstants::MEDICINE_TYPES, true)) {
                return ApiResponse::error(
                    "Invalid medicine type '{$type}'. Allowed types: ".implode(', ', PharmacyConstants::MEDICINE_TYPES),
                    ['Invalid type'],
                    400
                );
            }
            $medicine->type = $type;
        }

        $sellingKey = $request->has('sellingPrice') ? 'sellingPrice' : ($request->has('selling_price') ? 'selling_price' : null);
        if ($sellingKey !== null) {
            $val = $request->input($sellingKey);
            if (! is_numeric($val) || (float) $val < 0) {
                return ApiResponse::error('Selling price cannot be negative.', ['Invalid sellingPrice'], 400);
            }
            $medicine->selling_price = max(0, (float) $val);
        }

        $purchaseKey = $request->has('purchasePrice') ? 'purchasePrice' : ($request->has('purchase_price') ? 'purchase_price' : null);
        if ($purchaseKey !== null) {
            $val = $request->input($purchaseKey);
            if (! is_numeric($val) || (float) $val < 0) {
                return ApiResponse::error('Purchase price cannot be negative.', ['Invalid purchasePrice'], 400);
            }
            $medicine->purchase_price = max(0, (float) $val);
        }

        if ($request->has('name')) {
            $medicine->name = trim((string) $request->input('name'));
        }
        if ($genericKey) {
            $medicine->generic_name = trim((string) $request->input($genericKey));
        }
        if ($request->has('brand')) {
            $medicine->brand = trim((string) $request->input('brand'));
        }
        if ($request->has('formula')) {
            $medicine->formula = trim((string) $request->input('formula'));
        }
        if ($request->has('strength') && trim((string) $request->input('strength')) !== '') {
            $medicine->strength = trim((string) $request->input('strength'));
        }
        if ($request->has('category') && trim((string) $request->input('category')) !== '') {
            $medicine->category = trim((string) $request->input('category'));
        }
        if ($request->has('usage')) {
            $medicine->usage = trim((string) $request->input('usage'));
        }
        if ($request->has('manufacturer')) {
            $medicine->manufacturer = trim((string) $request->input('manufacturer'));
        }

        $activeKey = $request->has('isActive') ? 'isActive' : ($request->has('is_active') ? 'is_active' : null);
        if ($activeKey !== null) {
            $medicine->is_active = filter_var($request->input($activeKey), FILTER_VALIDATE_BOOLEAN);
        }

        $rackUpdated = false;
        if ($request->has('rack') && trim((string) $request->input('rack')) !== '') {
            $medicine->rack = trim((string) $request->input('rack'));
            $rackUpdated = true;
        }
        if ($request->has('shelf') && trim((string) $request->input('shelf')) !== '') {
            $medicine->shelf = trim((string) $request->input('shelf'));
            $rackUpdated = true;
        }

        $alertKey = $request->has('minStockAlert') ? 'minStockAlert' : ($request->has('min_stock_alert') ? 'min_stock_alert' : null);
        if ($alertKey !== null) {
            $medicine->min_stock_alert = max(1, (int) $request->input($alertKey));
        }

        $actor = $request->user() ?? Auth::user();
        if ($actor instanceof Employee) {
            $medicine->updated_by = $actor->id;
        }

        DB::transaction(function () use ($medicine, $rackUpdated): void {
            $medicine->save();

            // Cascade rack/shelf/location updates to linked batches when present
            if ($rackUpdated && Schema::hasTable('batches')) {
                DB::table('batches')
                    ->where('medicine_id', $medicine->id)
                    ->update([
                        'rack' => $medicine->rack,
                        'shelf' => $medicine->shelf,
                        'location' => "{$medicine->rack}, {$medicine->shelf}",
                        'updated_at' => now(),
                    ]);
            }
        });

        Medicine::attachDynamicBatchData([$medicine]);

        return ApiResponse::success(
            "Medicine '{$medicine->name}' updated successfully",
            (new MedicineResource($medicine))->resolve($request)
        );
    }

    /**
     * DELETE /api/v1/medicines/{id}
     * Admin only. Deletes linked batches and medicine inside a MySQL transaction,
     * or safely archives if referenced by historical sale_items.
     */
    public function destroy(string $id): JsonResponse
    {
        $medicine = $this->findMedicine($id);
        if (! $medicine) {
            return ApiResponse::error('Medicine not found', ['No medicine matches identifier'], 404);
        }

        $deletedMeta = [
            'archived' => false,
            'deleted' => true,
            'id' => $medicine->id,
            'medicineId' => $medicine->medicine_id,
            'name' => $medicine->name,
        ];

        $hasSalesReferences = Schema::hasTable('sale_items')
            && DB::table('sale_items')->where('medicine_id', $medicine->id)->exists();

        if ($hasSalesReferences) {
            $medicine->is_active = false;
            $medicine->save();
            $deletedMeta['archived'] = true;
            $deletedMeta['deleted'] = false;

            return ApiResponse::success(
                "Medicine '{$medicine->name}' has historical sales records and was safely archived.",
                $deletedMeta
            );
        }

        DB::transaction(function () use ($medicine): void {
            if (Schema::hasTable('batches')) {
                DB::table('batches')->where('medicine_id', $medicine->id)->delete();
            }
            $medicine->delete();
        });

        return ApiResponse::success(
            "Medicine '{$medicine->name}' and its stock batches deleted successfully.",
            $deletedMeta
        );
    }
}
