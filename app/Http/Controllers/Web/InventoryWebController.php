<?php

namespace App\Http\Controllers\Web;

use App\Constants\PharmacyConstants;
use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Employee;
use App\Models\Medicine;
use App\Models\Setting;
use App\Models\StockHistory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InventoryWebController extends Controller
{
    /**
     * GET /inventory
     * Render Inventory & Batch Management Blade view with initial batches, KPI summary,
     * active medicines catalog, categories, and StockHistory audit logs.
     */
    public function index(Request $request): View
    {
        /** @var Employee $actor */
        $actor = Auth::user();
        $actor->load('permissions');

        $settings = Setting::current();
        $defaultLowThreshold = (int) ($settings->low_stock_threshold ?? 15);
        $nearExpiryDays = (int) ($settings->near_expiry_days ?? 60);

        $batchModels = Batch::query()
            ->with('medicine')
            ->orderBy('expiry_date', 'asc')
            ->get();

        $batchesPayload = $batchModels
            ->map(fn (Batch $b) => $b->toApiArray())
            ->values()
            ->all();

        // Compute initial KPI summary metrics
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

        foreach ($batchModels as $batch) {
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

        $medicinesModels = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name', 'asc')
            ->get();

        $medicinesList = $medicinesModels->map(fn (Medicine $m) => [
            'id' => $m->id,
            'medicineId' => $m->medicine_id,
            'name' => $m->name,
            'genericName' => $m->generic_name,
            'brand' => $m->brand ?? '',
            'strength' => $m->strength,
            'type' => $m->type,
            'category' => $m->category,
            'purchasePrice' => round((float) $m->purchase_price, 2),
            'sellingPrice' => round((float) $m->selling_price, 2),
            'rack' => $m->rack ?? 'Rack A-1',
            'shelf' => $m->shelf ?? 'Shelf 1',
            'minStockAlert' => (int) ($m->min_stock_alert ?? $defaultLowThreshold),
        ])->values()->all();

        $summary = [
            'totalMedicines' => $medicinesModels->count(),
            'totalBatches' => $batchModels->count(),
            'totalStock' => $totalStock,
            'availableStock' => $availableStock,
            'inStockCount' => $inStockCount,
            'lowStockCount' => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
            'nearExpiryCount' => $nearExpiryCount,
            'expiredStockCount' => $expiredStockCount,
            'expiredUnits' => $expiredUnits,
            'totalCostValue' => round($totalCostValue, 2),
            'totalRetailValue' => round($totalRetailValue, 2),
        ];

        $dbCategories = $medicinesModels
            ->pluck('category')
            ->map(fn ($c) => trim((string) $c))
            ->filter(fn ($c) => $c !== '')
            ->unique()
            ->values()
            ->all();

        $categories = array_values(array_unique(array_merge(
            $dbCategories,
            PharmacyConstants::DEFAULT_THERAPEUTIC_CATEGORIES
        )));

        usort($categories, function (string $a, string $b): int {
            if ($a === 'Other') {
                return 1;
            }
            if ($b === 'Other') {
                return -1;
            }

            return strcasecmp($a, $b);
        });

        // Enrich recent 200 stock history audit rows with medicineName & batchNumber
        $historyRows = StockHistory::query()
            ->orderByDesc('date_time')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $medNameByCode = $medicinesModels->pluck('name', 'medicine_id');
        $batchNumByCode = $batchModels->pluck('batch_number', 'batch_id');

        $stockHistory = $historyRows->map(function (StockHistory $h) use ($medNameByCode, $batchNumByCode): array {
            $arr = $h->toApiArray();
            $arr['medicineName'] = $medNameByCode[$h->medicine_id] ?? $h->medicine_id;
            $arr['batchNumber'] = $batchNumByCode[$h->batch_id] ?? $h->batch_id;

            return $arr;
        })->values()->all();

        // Optional URL query filter (?status=Low+Stock or ?expiry=EXPIRED)
        $rawStatus = strtolower(trim((string) $request->query('status', '')));
        $rawExpiry = strtolower(trim((string) $request->query('expiry', '')));

        $initialStatusFilter = match ($rawStatus) {
            'in stock', 'in_stock', 'in-stock' => PharmacyConstants::BATCH_STOCK_STATUS['IN_STOCK'],
            'low stock', 'low_stock', 'low-stock' => PharmacyConstants::BATCH_STOCK_STATUS['LOW_STOCK'],
            'out of stock', 'out_of_stock', 'out-of-stock' => PharmacyConstants::BATCH_STOCK_STATUS['OUT_OF_STOCK'],
            'near expiry', 'near_expiry', 'near-expiry', 'expiring_soon' => PharmacyConstants::BATCH_STOCK_STATUS['NEAR_EXPIRY'],
            'expired' => PharmacyConstants::BATCH_STOCK_STATUS['EXPIRED'],
            default => $rawExpiry === 'expired' ? PharmacyConstants::BATCH_STOCK_STATUS['EXPIRED'] : 'ALL',
        };

        return view('inventory.index', [
            'batches' => $batchesPayload,
            'medicines' => $medicinesList,
            'categories' => $categories,
            'stockHistory' => $stockHistory,
            'summary' => $summary,
            'initialStatusFilter' => $initialStatusFilter,
            'currentUserProfile' => $actor->toProfileArray(),
        ]);
    }
}
