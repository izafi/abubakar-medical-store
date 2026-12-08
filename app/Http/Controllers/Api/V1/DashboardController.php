<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\StockHistory;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Reusable optimized MySQL summary metrics builder.
     */
    public static function buildSummaryData(): array
    {
        $settings = Setting::current();
        $lowStockThreshold = (int) ($settings->low_stock_threshold ?? 15);
        $nearExpiryDays = (int) ($settings->near_expiry_days ?? 60);

        $todayStart = now()->startOfDay();
        $todayDate = $todayStart->toDateString();
        $monthStart = now()->startOfMonth();
        $nearExpiryDate = $todayStart->copy()->addDays($nearExpiryDays)->toDateString();

        $totalMedicines = Medicine::query()->where('is_active', true)->count();
        $totalBatches = Batch::query()->count();
        $totalStockUnits = (int) Batch::query()->sum('quantity');

        $todayRow = DB::table('sales')
            ->where('status', 'Completed')
            ->where('sale_date_time', '>=', $todayStart)
            ->selectRaw('COALESCE(SUM(final_amount), 0) AS revenue, COUNT(*) AS cnt')
            ->first();

        $todaySales = round((float) ($todayRow->revenue ?? 0), 2);
        $todaySalesCount = (int) ($todayRow->cnt ?? 0);

        $monthlyRevenue = round((float) DB::table('sales')
            ->where('status', 'Completed')
            ->where('sale_date_time', '>=', $monthStart)
            ->sum('final_amount'), 2);

        $lowStockCount = Batch::query()
            ->where('quantity', '>', 0)
            ->where('quantity', '<=', $lowStockThreshold)
            ->whereDate('expiry_date', '>=', $todayDate)
            ->count();

        $expiredCount = Batch::query()
            ->whereDate('expiry_date', '<', $todayDate)
            ->count();

        $nearExpiryCount = Batch::query()
            ->where('quantity', '>', 0)
            ->whereDate('expiry_date', '>=', $todayDate)
            ->whereDate('expiry_date', '<=', $nearExpiryDate)
            ->count();

        return [
            'totalMedicines' => $totalMedicines,
            'totalBatches' => $totalBatches,
            'totalStockUnits' => $totalStockUnits,
            'todaySales' => $todaySales,
            'todayRevenue' => $todaySales,
            'todaySalesCount' => $todaySalesCount,
            'monthlyRevenue' => $monthlyRevenue,
            'lowStock' => $lowStockCount,
            'lowStockCount' => $lowStockCount,
            'expiredMedicines' => $expiredCount,
            'expiredCount' => $expiredCount,
            'nearExpiryMedicines' => $nearExpiryCount,
            'nearExpiryCount' => $nearExpiryCount,
            'thresholds' => [
                'lowStockThreshold' => $lowStockThreshold,
                'nearExpiryDays' => $nearExpiryDays,
            ],
        ];
    }

    /**
     * Reusable continuous 14-day sales chart builder using MySQL GROUP BY DATE(sale_date_time).
     */
    public static function buildSalesChartData(): array
    {
        $start = now()->startOfDay()->subDays(13);

        $rows = DB::table('sales')
            ->where('status', 'Completed')
            ->where('sale_date_time', '>=', $start)
            ->selectRaw('DATE(sale_date_time) AS sale_day, COALESCE(SUM(final_amount), 0) AS total_revenue, COUNT(*) AS orders_count')
            ->groupByRaw('DATE(sale_date_time)')
            ->get()
            ->keyBy('sale_day');

        $chartData = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->startOfDay()->subDays($i);
            $dateStr = $day->toDateString();
            $row = $rows->get($dateStr);
            $revenue = round((float) ($row->total_revenue ?? 0), 2);
            $ordersCount = (int) ($row->orders_count ?? 0);

            $chartData[] = [
                'date' => $dateStr,
                'label' => $day->format('M j'),
                'revenue' => $revenue,
                'ordersCount' => $ordersCount,
                'value' => $revenue,
            ];
        }

        return $chartData;
    }

    /**
     * Reusable continuous 14-day stock inflow chart builder using MySQL GROUP BY DATE(date_time).
     */
    public static function buildPurchasesChartData(): array
    {
        $start = now()->startOfDay()->subDays(13);

        $rows = DB::table('stock_histories')
            ->where('date_time', '>=', $start)
            ->where('changed_quantity', '>', 0)
            ->where(function ($q): void {
                $q->whereIn('action_type', ['ADD', 'Add Stock'])
                    ->orWhere('changed_quantity', '>', 0);
            })
            ->selectRaw('DATE(date_time) AS entry_day, COALESCE(SUM(changed_quantity), 0) AS total_units, COUNT(*) AS entries_count')
            ->groupByRaw('DATE(date_time)')
            ->get()
            ->keyBy('entry_day');

        $chartData = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->startOfDay()->subDays($i);
            $dateStr = $day->toDateString();
            $row = $rows->get($dateStr);
            $units = max(0, (int) ($row->total_units ?? 0));
            $entriesCount = (int) ($row->entries_count ?? 0);

            $chartData[] = [
                'date' => $dateStr,
                'label' => $day->format('M j'),
                'units' => $units,
                'entriesCount' => $entriesCount,
                'value' => $units,
            ];
        }

        return $chartData;
    }

    /**
     * Reusable stock-by-category SQL JOIN + GROUP BY query.
     */
    public static function buildStockByCategoryData(): array
    {
        $rows = DB::table('batches')
            ->join('medicines', 'batches.medicine_id', '=', 'medicines.id')
            ->selectRaw('medicines.category AS category_name, COALESCE(SUM(GREATEST(batches.quantity, 0)), 0) AS total_qty')
            ->groupBy('medicines.category')
            ->orderByDesc('total_qty')
            ->get();

        $grouped = [];
        $totalUnits = 0;
        foreach ($rows as $row) {
            $cat = trim((string) ($row->category_name ?? '')) ?: 'General';
            $qty = max(0, (int) $row->total_qty);
            $grouped[$cat] = ($grouped[$cat] ?? 0) + $qty;
            $totalUnits += $qty;
        }

        arsort($grouped);

        $categories = [];
        foreach ($grouped as $category => $count) {
            $categories[] = [
                'category' => (string) $category,
                'count' => (int) $count,
                'percentage' => $totalUnits > 0 ? round(($count / $totalUnits) * 100, 1) : 0.0,
            ];
        }

        return [
            'totalUnits' => $totalUnits,
            'categories' => $categories,
        ];
    }

    /**
     * Reusable actionable alerts payload (top 10 low-stock, expired, near-expiry, and reorder alerts).
     */
    public static function buildAlertsData(): array
    {
        $settings = Setting::current();
        $lowStockThreshold = (int) ($settings->low_stock_threshold ?? 15);
        $nearExpiryDays = (int) ($settings->near_expiry_days ?? 60);

        $todayDate = now()->startOfDay()->toDateString();
        $nearExpiryDate = now()->startOfDay()->addDays($nearExpiryDays)->toDateString();

        $lowStockBatches = Batch::query()
            ->with('medicine')
            ->where('quantity', '>', 0)
            ->where('quantity', '<=', $lowStockThreshold)
            ->whereDate('expiry_date', '>=', $todayDate)
            ->orderBy('quantity', 'asc')
            ->limit(10)
            ->get()
            ->map(fn (Batch $b) => $b->toApiArray())
            ->values()
            ->all();

        $expiredBatches = Batch::query()
            ->with('medicine')
            ->whereDate('expiry_date', '<', $todayDate)
            ->orderBy('expiry_date', 'asc')
            ->limit(10)
            ->get()
            ->map(fn (Batch $b) => $b->toApiArray())
            ->values()
            ->all();

        $nearExpiryBatches = Batch::query()
            ->with('medicine')
            ->where('quantity', '>', 0)
            ->whereDate('expiry_date', '>=', $todayDate)
            ->whereDate('expiry_date', '<=', $nearExpiryDate)
            ->orderBy('expiry_date', 'asc')
            ->limit(10)
            ->get()
            ->map(fn (Batch $b) => $b->toApiArray())
            ->values()
            ->all();

        $stockByMedId = DB::table('batches')
            ->whereDate('expiry_date', '>=', $todayDate)
            ->selectRaw('medicine_id, COALESCE(SUM(quantity), 0) AS available_stock')
            ->groupBy('medicine_id')
            ->pluck('available_stock', 'medicine_id');

        $reorderAlerts = Medicine::query()
            ->where('is_active', true)
            ->get(['id', 'medicine_id', 'name', 'generic_name', 'brand', 'category', 'min_stock_alert', 'rack', 'shelf'])
            ->filter(function (Medicine $med) use ($stockByMedId, $lowStockThreshold): bool {
                $qty = (int) ($stockByMedId[$med->id] ?? 0);
                $threshold = (int) ($med->min_stock_alert ?: $lowStockThreshold);

                return $qty <= $threshold;
            })
            ->map(function (Medicine $med) use ($stockByMedId, $lowStockThreshold): array {
                return [
                    'medicineId' => $med->id,
                    'medicineCode' => $med->medicine_id,
                    'name' => $med->name,
                    'genericName' => $med->generic_name,
                    'brand' => $med->brand ?? '',
                    'category' => $med->category,
                    'currentStock' => (int) ($stockByMedId[$med->id] ?? 0),
                    'minStockAlert' => (int) ($med->min_stock_alert ?: $lowStockThreshold),
                    'rack' => $med->rack,
                    'shelf' => $med->shelf,
                ];
            })
            ->values();

        return [
            'lowStock' => $lowStockBatches,
            'expired' => $expiredBatches,
            'nearExpiry' => $nearExpiryBatches,
            'reorderAlerts' => $reorderAlerts->take(15)->all(),
            'counts' => [
                'lowStock' => count($lowStockBatches),
                'expired' => count($expiredBatches),
                'nearExpiry' => count($nearExpiryBatches),
                'reorderAlerts' => $reorderAlerts->count(),
            ],
        ];
    }

    /**
     * Reusable recent completed sales helper.
     */
    public static function buildRecentSalesData(int $limit = 5): array
    {
        return Sale::query()
            ->with('items')
            ->where('status', 'Completed')
            ->orderByDesc('sale_date_time')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Sale $s) => $s->toApiArray())
            ->values()
            ->all();
    }

    /**
     * Reusable recent stock activities helper.
     */
    public static function buildRecentActivitiesData(int $limit = 10): array
    {
        $rows = StockHistory::query()
            ->orderByDesc('date_time')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $medMap = Medicine::query()
            ->whereIn('medicine_id', $rows->pluck('medicine_id')->unique()->all())
            ->pluck('name', 'medicine_id');

        $batchMap = Batch::query()
            ->whereIn('batch_id', $rows->pluck('batch_id')->unique()->all())
            ->pluck('batch_number', 'batch_id');

        return $rows->map(function (StockHistory $h) use ($medMap, $batchMap): array {
            $arr = $h->toApiArray();
            $arr['medicineName'] = $medMap[$h->medicine_id] ?? $h->medicine_id;
            $arr['batchNumber'] = $batchMap[$h->batch_id] ?? $h->batch_id;

            return $arr;
        })->values()->all();
    }

    /**
     * GET /api/v1/dashboard/summary
     */
    public function summary(): JsonResponse
    {
        return ApiResponse::success(
            'Dashboard summary metrics calculated successfully',
            self::buildSummaryData()
        );
    }

    /**
     * GET /api/v1/dashboard/sales-chart
     */
    public function salesChart(): JsonResponse
    {
        return ApiResponse::success(
            '14-Day sales chart data generated successfully',
            self::buildSalesChartData()
        );
    }

    /**
     * GET /api/v1/dashboard/purchases-chart
     */
    public function purchasesChart(): JsonResponse
    {
        return ApiResponse::success(
            '14-Day purchases chart data generated successfully',
            self::buildPurchasesChartData()
        );
    }

    /**
     * GET /api/v1/dashboard/stock-by-category
     */
    public function stockByCategory(): JsonResponse
    {
        return ApiResponse::success(
            'Stock by category calculated successfully',
            self::buildStockByCategoryData()
        );
    }

    /**
     * GET /api/v1/dashboard/recent-sales
     */
    public function recentSales(Request $request): JsonResponse
    {
        $limit = min(50, max(1, (int) $request->query('limit', 5)));

        return ApiResponse::success(
            'Recent completed sales retrieved',
            self::buildRecentSalesData($limit)
        );
    }

    /**
     * GET /api/v1/dashboard/alerts
     */
    public function alerts(): JsonResponse
    {
        return ApiResponse::success(
            'Actionable dashboard alerts retrieved',
            self::buildAlertsData()
        );
    }

    /**
     * GET /api/v1/dashboard/recent-activities
     */
    public function recentActivities(Request $request): JsonResponse
    {
        $limit = min(50, max(1, (int) $request->query('limit', 10)));

        return ApiResponse::success(
            'Recent inventory activities retrieved',
            self::buildRecentActivitiesData($limit)
        );
    }

    /**
     * GET /api/v1/dashboard
     * Comprehensive Master Dashboard Endpoint.
     */
    public function index(): JsonResponse
    {
        $categoryData = self::buildStockByCategoryData();

        return ApiResponse::success('Dashboard metrics retrieved successfully', [
            'cards' => self::buildSummaryData(),
            'charts' => [
                'sales14Days' => self::buildSalesChartData(),
                'purchases14Days' => self::buildPurchasesChartData(),
                'categoryStock' => $categoryData['categories'],
            ],
            'tables' => [
                'recentSales' => self::buildRecentSalesData(5),
                'recentActivities' => self::buildRecentActivitiesData(10),
            ],
            'alerts' => self::buildAlertsData(),
        ]);
    }
}
