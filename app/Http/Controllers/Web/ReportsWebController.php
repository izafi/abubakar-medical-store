<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Api\V1\ReportsController;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Medicine;
use Illuminate\View\View;

class ReportsWebController extends Controller
{
    /**
     * GET /reports
     * Financial & Operational Reports workspace replicating admin/src/pages/Reports.jsx.
     */
    public function index(): View
    {
        $initialSalesReport = ReportsController::buildSalesReport(['dateRange' => 'all']);

        $employees = Employee::query()
            ->orderBy('name')
            ->pluck('name')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $categories = Medicine::query()
            ->where('is_active', true)
            ->orderBy('category')
            ->pluck('category')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return view('reports.index', [
            'pageTitle' => 'Financial Reports',
            'initialSalesReport' => $initialSalesReport,
            'employees' => $employees,
            'categories' => $categories,
        ]);
    }
}
