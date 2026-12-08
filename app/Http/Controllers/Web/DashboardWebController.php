<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardWebController extends Controller
{
    /**
     * GET /dashboard
     * Executive Pharmacy Operations Dashboard replicating admin/src/pages/Dashboard.jsx.
     */
    public function index(): View
    {
        $summary = DashboardController::buildSummaryData();
        $sales14 = DashboardController::buildSalesChartData();
        $purchases14 = DashboardController::buildPurchasesChartData();
        $categoryStock = DashboardController::buildStockByCategoryData();
        $alerts = DashboardController::buildAlertsData();
        $recentSales = DashboardController::buildRecentSalesData(5);
        $recentActivities = DashboardController::buildRecentActivitiesData(5);

        return view('dashboard.index', [
            'pageTitle' => 'Store Dashboard',
            'summary' => $summary,
            'sales14' => $sales14,
            'purchases14' => $purchases14,
            'categoryStock' => $categoryStock,
            'alerts' => $alerts,
            'recentSales' => $recentSales,
            'recentActivities' => $recentActivities,
        ]);
    }
}
