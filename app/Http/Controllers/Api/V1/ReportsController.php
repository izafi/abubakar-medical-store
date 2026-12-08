<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Batch;
use App\Models\Medicine;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\StockHistory;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportsController extends Controller
{
    /**
     * Shared MySQL date-range resolver supporting:
     * today/daily, yesterday, weekly/7days/week, monthly/30days/this_month, yearly/this_year,
     * and custom startDate..endDate.
     *
     * @return array{start?: Carbon, end?: Carbon, endExclusive?: Carbon}|null
     */
    public static function resolveDateRange(
        ?string $filterType = null,
        ?string $dateRange = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): ?array {
        $mode = strtolower(trim((string) ($filterType ?: $dateRange ?: '')));
        $todayStart = now()->startOfDay();

        if ($mode === 'daily' || $mode === 'today') {
            return ['start' => $todayStart];
        }

        if ($mode === 'yesterday') {
            return [
                'start' => $todayStart->copy()->subDay(),
                'endExclusive' => $todayStart,
            ];
        }

        if ($mode === 'weekly' || $mode === '7days' || $mode === 'week') {
            return ['start' => $todayStart->copy()->subDays(7)];
        }

        if ($mode === 'monthly' || $mode === '30days' || $mode === 'this_month') {
            return ['start' => now()->startOfMonth()];
        }

        if ($mode === 'yearly' || $mode === 'this_year') {
            return ['start' => now()->startOfYear()];
        }

        if ($startDate || $endDate) {
            $range = [];
            if ($startDate) {
                try {
                    $range['start'] = Carbon::parse($startDate)->startOfDay();
                } catch (\Throwable) {
                    // Ignore malformed startDate
                }
            }
            if ($endDate) {
                try {
                    $range['end'] = Carbon::parse($endDate)->endOfDay();
                } catch (\Throwable) {
                    // Ignore malformed endDate
                }
            }

            return $range !== [] ? $range : null;
        }

        return null;
    }

    /**
     * Apply a resolved date-range constraint to an Eloquent or Query Builder instance.
     */
    protected static function applyDateRange($query, string $column, ?array $range): void
    {
        if (! $range) {
            return;
        }
        if (isset($range['start'])) {
            $query->where($column, '>=', $range['start']);
        }
        if (isset($range['endExclusive'])) {
            $query->where($column, '<', $range['endExclusive']);
        }
        if (isset($range['end'])) {
            $query->where($column, '<=', $range['end']);
        }
    }

    /**
     * Reusable Sales Report builder.
     */
    public static function buildSalesReport(array $params = []): array
    {
        $dateRange = self::resolveDateRange(
            $params['filterType'] ?? null,
            $params['dateRange'] ?? null,
            $params['startDate'] ?? null,
            $params['endDate'] ?? null
        );

        $query = Sale::query()
            ->with('items')
            ->where('status', 'Completed');

        self::applyDateRange($query, 'sale_date_time', $dateRange);

        $employee = trim((string) ($params['employee'] ?? ''));
        if ($employee !== '' && strtolower($employee) !== 'all') {
            $query->whereRaw('LOWER(employee_name) = ?', [strtolower($employee)]);
        }

        $employeeId = trim((string) ($params['employeeId'] ?? ''));
        if ($employeeId !== '' && strtolower($employeeId) !== 'all') {
            $query->where('employee_id', $employeeId);
        }

        $paymentMethod = trim((string) ($params['paymentMethod'] ?? ''));
        if ($paymentMethod !== '' && strtolower($paymentMethod) !== 'all') {
            $query->where('payment_method', $paymentMethod);
        }

        $sales = $query
            ->orderByDesc('sale_date_time')
            ->orderByDesc('id')
            ->get();

        $totalInvoices = 0;
        $totalUnitsSold = 0;
        $totalSubtotal = 0.0;
        $totalDiscount = 0.0;
        $totalRevenue = 0.0;
        $cashRevenue = 0.0;
        $cardRevenue = 0.0;

        $timelineMap = [];

        foreach ($sales as $sale) {
            $totalInvoices++;
            $subtotal = (float) ($sale->subtotal ?? 0);
            $discount = (float) ($sale->total_discount ?? 0);
            $finalAmount = (float) ($sale->final_amount ?? 0);

            $totalSubtotal += $subtotal;
            $totalDiscount += $discount;
            $totalRevenue += $finalAmount;

            if ($sale->payment_method === 'Cash') {
                $cashRevenue += $finalAmount;
            } elseif ($sale->payment_method === 'Card') {
                $cardRevenue += $finalAmount;
            }

            $saleUnits = (int) $sale->items->sum('quantity');
            $totalUnitsSold += $saleUnits;

            $dateKey = ($sale->sale_date_time ?? $sale->created_at ?? now())->toDateString();
            if (! isset($timelineMap[$dateKey])) {
                $timelineMap[$dateKey] = [
                    'date' => $dateKey,
                    'invoicesCount' => 0,
                    'unitsSold' => 0,
                    'subtotal' => 0.0,
                    'discount' => 0.0,
                    'revenue' => 0.0,
                ];
            }

            $timelineMap[$dateKey]['invoicesCount']++;
            $timelineMap[$dateKey]['unitsSold'] += $saleUnits;
            $timelineMap[$dateKey]['subtotal'] = round($timelineMap[$dateKey]['subtotal'] + $subtotal, 2);
            $timelineMap[$dateKey]['discount'] = round($timelineMap[$dateKey]['discount'] + $discount, 2);
            $timelineMap[$dateKey]['revenue'] = round($timelineMap[$dateKey]['revenue'] + $finalAmount, 2);
        }

        krsort($timelineMap);

        return [
            'summary' => [
                'totalInvoices' => $totalInvoices,
                'totalUnitsSold' => $totalUnitsSold,
                'totalSubtotal' => round($totalSubtotal, 2),
                'totalDiscount' => round($totalDiscount, 2),
                'totalRevenue' => round($totalRevenue, 2),
                'cashRevenue' => round($cashRevenue, 2),
                'cardRevenue' => round($cardRevenue, 2),
            ],
            'timeline' => array_values($timelineMap),
            'sales' => $sales->map(fn (Sale $s) => $s->toApiArray())->values()->all(),
        ];
    }

    /**
     * Reusable Financial Revenue Report builder using MySQL SUM & DATE_FORMAT('%Y-%m').
     */
    public static function buildRevenueReport(array $params = []): array
    {
        $dateRange = self::resolveDateRange(
            $params['filterType'] ?? null,
            $params['dateRange'] ?? null,
            $params['startDate'] ?? null,
            $params['endDate'] ?? null
        );

        $baseQuery = DB::table('sales')->where('status', 'Completed');
        self::applyDateRange($baseQuery, 'sale_date_time', $dateRange);

        $paymentMethod = trim((string) ($params['paymentMethod'] ?? ''));
        if ($paymentMethod !== '' && strtolower($paymentMethod) !== 'all') {
            $baseQuery->where('payment_method', $paymentMethod);
        }

        $employee = trim((string) ($params['employee'] ?? ''));
        if ($employee !== '' && strtolower($employee) !== 'all') {
            $baseQuery->whereRaw('LOWER(employee_name) = ?', [strtolower($employee)]);
        }

        $summaryRow = (clone $baseQuery)
            ->selectRaw("
                COALESCE(SUM(subtotal), 0) AS gross_revenue,
                COALESCE(SUM(total_discount), 0) AS total_discounts,
                COALESCE(SUM(final_amount), 0) AS net_revenue,
                COALESCE(SUM(CASE WHEN payment_method = 'Cash' THEN final_amount ELSE 0 END), 0) AS cash_sales,
                COALESCE(SUM(CASE WHEN payment_method = 'Card' THEN final_amount ELSE 0 END), 0) AS card_sales,
                COUNT(*) AS total_sales_count
            ")
            ->first();

        $monthlyRows = (clone $baseQuery)
            ->selectRaw("
                DATE_FORMAT(sale_date_time, '%Y-%m') AS month_key,
                COALESCE(SUM(subtotal), 0) AS gross_revenue,
                COALESCE(SUM(total_discount), 0) AS discounts,
                COALESCE(SUM(final_amount), 0) AS net_revenue,
                COUNT(*) AS cnt
            ")
            ->groupByRaw("DATE_FORMAT(sale_date_time, '%Y-%m')")
            ->orderByDesc('month_key')
            ->get();

        $monthlyBreakdown = $monthlyRows->map(fn ($row): array => [
            'month' => (string) $row->month_key,
            'grossRevenue' => round((float) $row->gross_revenue, 2),
            'discounts' => round((float) $row->discounts, 2),
            'netRevenue' => round((float) $row->net_revenue, 2),
            'count' => (int) $row->cnt,
        ])->values()->all();

        return [
            'summary' => [
                'grossRevenue' => round((float) ($summaryRow->gross_revenue ?? 0), 2),
                'totalDiscounts' => round((float) ($summaryRow->total_discounts ?? 0), 2),
                'netRevenue' => round((float) ($summaryRow->net_revenue ?? 0), 2),
                'cashSales' => round((float) ($summaryRow->cash_sales ?? 0), 2),
                'cardSales' => round((float) ($summaryRow->card_sales ?? 0), 2),
                'totalSalesCount' => (int) ($summaryRow->total_sales_count ?? 0),
            ],
            'monthlyBreakdown' => $monthlyBreakdown,
        ];
    }

    /**
     * Reusable Best-Selling Medicines Report builder using MySQL JOIN + GROUP BY.
     */
    public static function buildBestSellingMedicinesReport(array $params = []): array
    {
        $dateRange = self::resolveDateRange(
            $params['filterType'] ?? null,
            $params['dateRange'] ?? null,
            $params['startDate'] ?? null,
            $params['endDate'] ?? null
        );

        $limit = min(100, max(1, (int) ($params['limit'] ?? 10)));
        $category = trim((string) ($params['category'] ?? ''));

        $query = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->leftJoin('medicines', 'sale_items.medicine_id', '=', 'medicines.id')
            ->where('sales.status', 'Completed');

        self::applyDateRange($query, 'sales.sale_date_time', $dateRange);

        if ($category !== '' && strtolower($category) !== 'all') {
            $query->where('medicines.category', $category);
        }

        $rows = $query
            ->selectRaw('
                sale_items.medicine_id AS medicine_id,
                MAX(sale_items.medicine_name) AS medicine_name,
                MAX(COALESCE(sale_items.generic_name, "")) AS generic_name,
                MAX(COALESCE(sale_items.strength, "")) AS strength,
                MAX(COALESCE(medicines.category, "General")) AS category,
                COALESCE(SUM(sale_items.quantity), 0) AS units_sold,
                COALESCE(SUM(sale_items.total), 0) AS total_revenue,
                COUNT(*) AS sales_count
            ')
            ->groupBy('sale_items.medicine_id')
            ->orderByDesc('units_sold')
            ->limit($limit)
            ->get();

        $medicineIds = $rows->pluck('medicine_id')->filter()->unique()->all();
        $stockMap = $medicineIds !== []
            ? DB::table('batches')
                ->whereIn('medicine_id', $medicineIds)
                ->selectRaw('medicine_id, COALESCE(SUM(quantity), 0) AS current_stock')
                ->groupBy('medicine_id')
                ->pluck('current_stock', 'medicine_id')
            : collect();

        $ranking = $rows->map(fn ($row): array => [
            'medicineId' => $row->medicine_id !== null ? (int) $row->medicine_id : null,
            'medicineName' => (string) $row->medicine_name,
            'genericName' => (string) ($row->generic_name ?? ''),
            'strength' => (string) ($row->strength ?? ''),
            'category' => (string) ($row->category ?: 'General'),
            'unitsSold' => (int) $row->units_sold,
            'totalRevenue' => round((float) $row->total_revenue, 2),
            'salesCount' => (int) $row->sales_count,
            'currentStock' => (int) ($stockMap[$row->medicine_id] ?? 0),
        ])->values()->all();

        return [
            'count' => count($ranking),
            'ranking' => $ranking,
        ];
    }

    /**
     * Reusable Inventory Valuation & Stock Status Report builder.
     */
    public static function buildInventoryReport(array $params = []): array
    {
        $category = trim((string) ($params['category'] ?? ''));
        $settings = Setting::current();
        $lowStockThreshold = (int) ($settings->low_stock_threshold ?? 15);
        $nearExpiryDays = (int) ($settings->near_expiry_days ?? 60);
        $todayStart = now()->startOfDay();

        $medQuery = Medicine::query()->where('is_active', true);
        if ($category !== '' && strtolower($category) !== 'all') {
            $medQuery->where('category', $category);
        }
        $totalMedicines = $medQuery->count();

        $batchQuery = Batch::query()->with('medicine');
        if ($category !== '' && strtolower($category) !== 'all') {
            $batchQuery->whereHas('medicine', fn ($q) => $q->where('category', $category));
        }

        // Direct MySQL valuation aggregation for accuracy
        $valQuery = DB::table('batches')
            ->join('medicines', 'batches.medicine_id', '=', 'medicines.id');
        if ($category !== '' && strtolower($category) !== 'all') {
            $valQuery->where('medicines.category', $category);
        }
        $valRow = $valQuery
            ->selectRaw('
                COUNT(batches.id) AS total_batches,
                COALESCE(SUM(batches.quantity), 0) AS total_stock_units,
                COALESCE(SUM(batches.quantity * batches.purchase_price), 0) AS total_purchase_valuation,
                COALESCE(SUM(batches.quantity * batches.selling_price), 0) AS total_selling_valuation
            ')
            ->first();

        $batches = $batchQuery->orderBy('expiry_date', 'asc')->get();

        $inStockCount = 0;
        $lowStockCount = 0;
        $outOfStockCount = 0;
        $expiredCount = 0;
        $nearExpiryCount = 0;

        $batchReportList = [];

        foreach ($batches as $batch) {
            $parent = $batch->medicine;
            $qty = (int) ($batch->quantity ?? 0);
            $pPrice = (float) ($batch->purchase_price ?? 0);
            $sPrice = (float) ($batch->selling_price ?? 0);
            $expiry = $batch->expiry_date ? Carbon::parse($batch->expiry_date)->startOfDay() : null;
            $daysLeft = $expiry ? (int) $todayStart->diffInDays($expiry, false) : 0;

            if ($expiry && $daysLeft < 0) {
                $status = 'Expired';
                $expiredCount++;
            } elseif ($qty <= 0) {
                $status = 'Out of Stock';
                $outOfStockCount++;
            } elseif ($expiry && $daysLeft <= $nearExpiryDays) {
                $status = 'Near Expiry';
                $nearExpiryCount++;
            } elseif ($qty <= $lowStockThreshold) {
                $status = 'Low Stock';
                $lowStockCount++;
            } else {
                $status = 'In Stock';
                $inStockCount++;
            }

            $batchReportList[] = [
                'batchId' => $batch->batch_id,
                'batchNumber' => $batch->batch_number,
                'medicineName' => $parent?->name ?? 'Unknown',
                'category' => $parent?->category ?? 'General',
                'quantity' => $qty,
                'purchasePrice' => round($pPrice, 2),
                'sellingPrice' => round($sPrice, 2),
                'purchaseValuation' => round($qty * $pPrice, 2),
                'sellingValuation' => round($qty * $sPrice, 2),
                'expiryDate' => $batch->expiry_date?->toDateString(),
                'daysToExpiry' => $daysLeft,
                'status' => $status,
                'rack' => $batch->rack ?: ($parent?->rack ?: 'N/A'),
                'shelf' => $batch->shelf ?: ($parent?->shelf ?: 'N/A'),
            ];
        }

        $totalPurchaseValuation = round((float) ($valRow->total_purchase_valuation ?? 0), 2);
        $totalSellingValuation = round((float) ($valRow->total_selling_valuation ?? 0), 2);
        $potentialGrossProfit = round($totalSellingValuation - $totalPurchaseValuation, 2);

        return [
            'summary' => [
                'totalMedicines' => $totalMedicines,
                'totalBatches' => (int) ($valRow->total_batches ?? count($batchReportList)),
                'totalStockUnits' => (int) ($valRow->total_stock_units ?? 0),
                'purchaseValuation' => $totalPurchaseValuation,
                'totalPurchaseValuation' => $totalPurchaseValuation,
                'sellingValuation' => $totalSellingValuation,
                'totalSellingValuation' => $totalSellingValuation,
                'potentialGrossProfit' => $potentialGrossProfit,
                'projectedMargin' => $potentialGrossProfit,
                'inStockCount' => $inStockCount,
                'lowStockCount' => $lowStockCount,
                'outOfStockCount' => $outOfStockCount,
                'expiredCount' => $expiredCount,
                'nearExpiryCount' => $nearExpiryCount,
            ],
            'batches' => $batchReportList,
        ];
    }

    /**
     * Reusable Stock History Audit Report builder.
     */
    public static function buildStockHistoryReport(array $params = []): array
    {
        $query = StockHistory::query();

        $actionType = trim((string) ($params['actionType'] ?? ''));
        if ($actionType !== '' && strtolower($actionType) !== 'all') {
            $query->where('action_type', $actionType);
        }

        $employee = trim((string) ($params['employee'] ?? ''));
        if ($employee !== '' && strtolower($employee) !== 'all') {
            $query->whereRaw('LOWER(employee_name) = ?', [strtolower($employee)]);
        }

        $employeeId = trim((string) ($params['employeeId'] ?? ''));
        if ($employeeId !== '' && strtolower($employeeId) !== 'all') {
            $query->where('employee_id', $employeeId);
        }

        $medicineId = trim((string) ($params['medicineId'] ?? ''));
        if ($medicineId !== '') {
            $query->where('medicine_id', $medicineId);
        }

        $dateRange = self::resolveDateRange(
            $params['filterType'] ?? null,
            $params['dateRange'] ?? null,
            $params['startDate'] ?? null,
            $params['endDate'] ?? null
        );
        self::applyDateRange($query, 'date_time', $dateRange);

        $page = max(1, (int) ($params['page'] ?? 1));
        $limit = min(200, max(1, (int) ($params['limit'] ?? 50)));

        $total = (clone $query)->count();
        $records = (clone $query)
            ->orderByDesc('date_time')
            ->orderByDesc('id')
            ->forPage($page, $limit)
            ->get();

        $medMap = $records->isNotEmpty()
            ? Medicine::query()
                ->whereIn('medicine_id', $records->pluck('medicine_id')->unique()->all())
                ->pluck('name', 'medicine_id')
            : collect();

        $batchMap = $records->isNotEmpty()
            ? Batch::query()
                ->whereIn('batch_id', $records->pluck('batch_id')->unique()->all())
                ->pluck('batch_number', 'batch_id')
            : collect();

        $enrichedRecords = $records->map(function (StockHistory $h) use ($medMap, $batchMap): array {
            $arr = $h->toApiArray();
            $arr['medicineName'] = $medMap[$h->medicine_id] ?? $h->medicine_id;
            $arr['batchNumber'] = $batchMap[$h->batch_id] ?? $h->batch_id;

            return $arr;
        })->values()->all();

        $actionBreakdown = (clone $query)
            ->selectRaw('action_type, COUNT(*) AS cnt, COALESCE(SUM(changed_quantity), 0) AS total_units')
            ->groupBy('action_type')
            ->get()
            ->map(fn ($row): array => [
                '_id' => (string) $row->action_type,
                'actionType' => (string) $row->action_type,
                'count' => (int) $row->cnt,
                'totalUnits' => (int) $row->total_units,
            ])
            ->values()
            ->all();

        return [
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => max(1, (int) ceil($total / $limit)),
            ],
            'actionBreakdown' => $actionBreakdown,
            'records' => $enrichedRecords,
        ];
    }

    /**
     * Reusable Category-wise Inventory & Sales Analysis Report builder.
     */
    public static function buildCategoryReport(): array
    {
        $categoryStats = [];

        $medRows = DB::table('medicines')
            ->selectRaw('category, COUNT(*) AS medicines_count')
            ->groupBy('category')
            ->get();

        foreach ($medRows as $row) {
            $cat = trim((string) ($row->category ?? '')) ?: 'General';
            if (! isset($categoryStats[$cat])) {
                $categoryStats[$cat] = [
                    'category' => $cat,
                    'medicinesCount' => 0,
                    'totalStockUnits' => 0,
                    'purchaseValuation' => 0.0,
                    'sellingValuation' => 0.0,
                    'unitsSold' => 0,
                    'revenue' => 0.0,
                ];
            }
            $categoryStats[$cat]['medicinesCount'] += (int) $row->medicines_count;
        }

        $batchRows = DB::table('batches')
            ->join('medicines', 'batches.medicine_id', '=', 'medicines.id')
            ->selectRaw('
                medicines.category AS category,
                COALESCE(SUM(batches.quantity), 0) AS total_stock_units,
                COALESCE(SUM(batches.quantity * batches.purchase_price), 0) AS purchase_valuation,
                COALESCE(SUM(batches.quantity * batches.selling_price), 0) AS selling_valuation
            ')
            ->groupBy('medicines.category')
            ->get();

        foreach ($batchRows as $row) {
            $cat = trim((string) ($row->category ?? '')) ?: 'General';
            if (! isset($categoryStats[$cat])) {
                $categoryStats[$cat] = [
                    'category' => $cat,
                    'medicinesCount' => 0,
                    'totalStockUnits' => 0,
                    'purchaseValuation' => 0.0,
                    'sellingValuation' => 0.0,
                    'unitsSold' => 0,
                    'revenue' => 0.0,
                ];
            }
            $categoryStats[$cat]['totalStockUnits'] += (int) $row->total_stock_units;
            $categoryStats[$cat]['purchaseValuation'] = round($categoryStats[$cat]['purchaseValuation'] + (float) $row->purchase_valuation, 2);
            $categoryStats[$cat]['sellingValuation'] = round($categoryStats[$cat]['sellingValuation'] + (float) $row->selling_valuation, 2);
        }

        $saleRows = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('medicines', 'sale_items.medicine_id', '=', 'medicines.id')
            ->where('sales.status', 'Completed')
            ->selectRaw('
                medicines.category AS category,
                COALESCE(SUM(sale_items.quantity), 0) AS units_sold,
                COALESCE(SUM(sale_items.total), 0) AS revenue
            ')
            ->groupBy('medicines.category')
            ->get();

        foreach ($saleRows as $row) {
            $cat = trim((string) ($row->category ?? '')) ?: 'General';
            if (! isset($categoryStats[$cat])) {
                $categoryStats[$cat] = [
                    'category' => $cat,
                    'medicinesCount' => 0,
                    'totalStockUnits' => 0,
                    'purchaseValuation' => 0.0,
                    'sellingValuation' => 0.0,
                    'unitsSold' => 0,
                    'revenue' => 0.0,
                ];
            }
            $categoryStats[$cat]['unitsSold'] += (int) $row->units_sold;
            $categoryStats[$cat]['revenue'] = round($categoryStats[$cat]['revenue'] + (float) $row->revenue, 2);
        }

        return array_values($categoryStats);
    }

    /**
     * GET /api/v1/reports/sales
     */
    public function sales(Request $request): JsonResponse
    {
        return ApiResponse::success(
            'Sales report generated successfully',
            self::buildSalesReport($request->query())
        );
    }

    /**
     * GET /api/v1/reports/revenue
     */
    public function revenue(Request $request): JsonResponse
    {
        return ApiResponse::success(
            'Revenue report generated successfully',
            self::buildRevenueReport($request->query())
        );
    }

    /**
     * GET /api/v1/reports/best-selling-medicines
     */
    public function bestSellingMedicines(Request $request): JsonResponse
    {
        return ApiResponse::success(
            'Best selling medicines report generated',
            self::buildBestSellingMedicinesReport($request->query())
        );
    }

    /**
     * GET /api/v1/reports/inventory
     */
    public function inventory(Request $request): JsonResponse
    {
        return ApiResponse::success(
            'Inventory report generated successfully',
            self::buildInventoryReport($request->query())
        );
    }

    /**
     * GET /api/v1/reports/stock-history
     */
    public function stockHistory(Request $request): JsonResponse
    {
        return ApiResponse::success(
            'Stock history audit report generated',
            self::buildStockHistoryReport($request->query())
        );
    }

    /**
     * GET /api/v1/reports/category
     */
    public function category(): JsonResponse
    {
        return ApiResponse::success(
            'Category analysis report generated',
            self::buildCategoryReport()
        );
    }

    /**
     * GET /api/v1/reports/{reportType}
     * Backward-compatible generic report handler.
     */
    public function generic(Request $request, string $reportType): JsonResponse
    {
        return match ($reportType) {
            'sales' => $this->sales($request),
            'revenue' => $this->revenue($request),
            'best-selling-medicines', 'best_selling' => $this->bestSellingMedicines($request),
            'inventory', 'total_inventory' => $this->inventory($request),
            'stock-history' => $this->stockHistory($request),
            'category', 'category_stock' => $this->category(),
            'daily_sales' => ApiResponse::success(
                'Sales report generated successfully',
                self::buildSalesReport(array_merge($request->query(), ['filterType' => 'daily']))
            ),
            'weekly_sales' => ApiResponse::success(
                'Sales report generated successfully',
                self::buildSalesReport(array_merge($request->query(), ['filterType' => 'weekly']))
            ),
            'monthly_sales' => ApiResponse::success(
                'Sales report generated successfully',
                self::buildSalesReport(array_merge($request->query(), ['filterType' => 'monthly']))
            ),
            default => ApiResponse::error(
                "Report type '{$reportType}' not recognized",
                ['Invalid report type'],
                404
            ),
        };
    }
}
