<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Sale;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class SalesHistoryWebController extends Controller
{
    /**
     * GET /sales
     * Render Sales History & Customer Returns Blade page.
     */
    public function index(): View
    {
        /** @var Employee $actor */
        $actor = Auth::user();
        $actor->loadMissing('permissions');

        $allSales = Sale::query()
            ->with(['items', 'invoice'])
            ->orderByDesc('sale_date_time')
            ->orderByDesc('id')
            ->get();

        $todayStart = now()->startOfDay();
        $totalRevenue = 0.0;
        $todayRevenue = 0.0;
        $totalDiscountGiven = 0.0;
        $todaySalesCount = 0;
        $cashCount = 0;
        $cardCount = 0;
        $jazzCashCount = 0;
        $easyPaisaCount = 0;
        $bankTransferCount = 0;

        foreach ($allSales as $sale) {
            $amt = (float) $sale->final_amount;
            $disc = (float) $sale->total_discount;

            $totalRevenue += $amt;
            $totalDiscountGiven += $disc;

            if ($sale->sale_date_time && $sale->sale_date_time->gte($todayStart)) {
                $todaySalesCount++;
                $todayRevenue += $amt;
            }

            match ($sale->payment_method) {
                'Card' => $cardCount++,
                'JazzCash' => $jazzCashCount++,
                'EasyPaisa' => $easyPaisaCount++,
                'Bank Transfer' => $bankTransferCount++,
                default => $cashCount++,
            };
        }

        $totalCount = $allSales->count();
        $summary = [
            'totalSalesCount' => $totalCount,
            'todaySalesCount' => $todaySalesCount,
            'totalRevenue' => round($totalRevenue, 2),
            'todayRevenue' => round($todayRevenue, 2),
            'totalDiscountGiven' => round($totalDiscountGiven, 2),
            'averageOrderValue' => $totalCount > 0 ? round($totalRevenue / $totalCount, 2) : 0.0,
            'paymentMethods' => [
                'cash' => $cashCount,
                'card' => $cardCount,
                'jazzcash' => $jazzCashCount,
                'easypaisa' => $easyPaisaCount,
                'bankTransfer' => $bankTransferCount,
            ],
        ];

        $salesPayload = $allSales
            ->map(fn (Sale $s) => $s->toApiArray())
            ->values()
            ->all();

        $employees = Employee::query()
            ->orderBy('name', 'asc')
            ->get(['id', 'employee_id', 'name', 'username', 'role'])
            ->map(fn (Employee $e) => [
                'id' => $e->id,
                'employeeId' => $e->employee_id,
                'name' => $e->name,
                'username' => $e->username,
                'role' => $e->role,
            ])
            ->values()
            ->all();

        return view('sales.index', [
            'sales' => $salesPayload,
            'summary' => $summary,
            'employees' => $employees,
            'currentUserProfile' => $actor->toProfileArray(),
        ]);
    }
}
