<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Support\ApiResponse;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalesHistoryController extends Controller
{
    /**
     * Build shared Sales filter query for history & search endpoints.
     */
    public static function applySalesFilters(Builder $builder, Request $request): void
    {
        $queryStr = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));
        if ($queryStr !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $queryStr).'%';
            $builder->where(function (Builder $q) use ($like): void {
                $q->where('invoice_number', 'like', $like)
                    ->orWhere('patient_name', 'like', $like)
                    ->orWhere('doctor_name', 'like', $like)
                    ->orWhere('prescription', 'like', $like)
                    ->orWhere('prescription_ref', 'like', $like)
                    ->orWhere('employee_name', 'like', $like)
                    ->orWhereHas('items', function (Builder $iq) use ($like): void {
                        $iq->where('medicine_name', 'like', $like)
                            ->orWhere('batch_number', 'like', $like);
                    });
            });
        }

        $employee = $request->query('employee');
        if ($employee !== null && $employee !== '' && strtolower((string) $employee) !== 'all') {
            $empTrim = trim((string) $employee);
            $builder->where(function (Builder $q) use ($empTrim): void {
                $q->whereRaw('LOWER(employee_name) = ?', [strtolower($empTrim)])
                    ->orWhereRaw('LOWER(employee_username) = ?', [strtolower($empTrim)])
                    ->orWhere('employee_id', $empTrim);
            });
        }

        $employeeId = $request->query('employeeId');
        if ($employeeId !== null && $employeeId !== '' && strtolower((string) $employeeId) !== 'all') {
            $builder->where('employee_id', trim((string) $employeeId));
        }

        $paymentMethod = $request->query('paymentMethod');
        if ($paymentMethod !== null && $paymentMethod !== '' && strtolower((string) $paymentMethod) !== 'all') {
            $builder->where('payment_method', trim((string) $paymentMethod));
        }

        $status = $request->query('status');
        if ($status !== null && $status !== '' && strtolower((string) $status) !== 'all') {
            $builder->where('status', trim((string) $status));
        }

        $dateRange = strtolower(trim((string) ($request->query('dateRange') ?? '')));
        $startDate = $request->query('startDate');
        $endDate = $request->query('endDate');
        $todayStart = now()->startOfDay();

        if ($dateRange !== '' && $dateRange !== 'all') {
            if ($dateRange === 'today') {
                $builder->where('sale_date_time', '>=', $todayStart);
            } elseif ($dateRange === 'yesterday') {
                $builder->where('sale_date_time', '>=', $todayStart->copy()->subDay())
                    ->where('sale_date_time', '<', $todayStart);
            } elseif ($dateRange === 'week' || $dateRange === '7days') {
                $builder->where('sale_date_time', '>=', $todayStart->copy()->subDays(7));
            } elseif ($dateRange === 'month' || $dateRange === '30days' || $dateRange === 'this_month') {
                $builder->where('sale_date_time', '>=', now()->startOfMonth());
            } elseif ($dateRange === 'year' || $dateRange === 'this_year') {
                $builder->where('sale_date_time', '>=', now()->startOfYear());
            }
        } elseif ($startDate || $endDate) {
            if ($startDate) {
                $builder->where('sale_date_time', '>=', Carbon::parse((string) $startDate)->startOfDay());
            }
            if ($endDate) {
                $builder->where('sale_date_time', '<=', Carbon::parse((string) $endDate)->endOfDay());
            }
        }
    }

    /**
     * GET /api/v1/sales/history
     */
    public function index(Request $request): JsonResponse
    {
        $builder = Sale::query()->with(['items', 'invoice']);
        self::applySalesFilters($builder, $request);

        $allMatched = (clone $builder)->get();
        $total = $allMatched->count();

        $totalRevenue = round((float) $allMatched->sum('final_amount'), 2);
        $totalSubtotal = round((float) $allMatched->sum('subtotal'), 2);
        $totalDiscount = round((float) $allMatched->sum('total_discount'), 2);
        $cashRevenue = round((float) $allMatched->where('payment_method', 'Cash')->sum('final_amount'), 2);
        $cardRevenue = round((float) $allMatched->where('payment_method', 'Card')->sum('final_amount'), 2);

        $sortBy = $request->query('sortBy', 'sale_date_time');
        $sortCol = match ($sortBy) {
            'finalAmount', 'final_amount' => 'final_amount',
            'invoiceNumber', 'invoice_number' => 'invoice_number',
            'patientName', 'patient_name' => 'patient_name',
            default => 'sale_date_time',
        };
        $sortDir = strtolower((string) $request->query('sortOrder', 'desc')) === 'asc' ? 'asc' : 'desc';

        $pageNum = max(1, (int) $request->query('page', 1));
        $limitParam = $request->query('limit');
        $isPaginated = $limitParam !== null && $limitParam !== 'all' && (int) $limitParam > 0;
        $limitNum = $isPaginated ? (int) $limitParam : 0;

        $builder->orderBy($sortCol, $sortDir)->orderByDesc('id');
        if ($limitNum > 0) {
            $builder->skip(($pageNum - 1) * $limitNum)->take($limitNum);
        }

        $sales = $builder->get()->map(fn (Sale $s) => $s->toApiArray())->values()->all();

        return response()->json([
            'success' => true,
            'message' => 'Sales history retrieved successfully',
            'data' => $sales,
            'summary' => [
                'totalSales' => $total,
                'totalRevenue' => $totalRevenue,
                'totalSubtotal' => $totalSubtotal,
                'totalDiscount' => $totalDiscount,
                'cashRevenue' => $cashRevenue,
                'cardRevenue' => $cardRevenue,
            ],
            'pagination' => [
                'total' => $total,
                'page' => $pageNum,
                'limit' => $limitNum > 0 ? $limitNum : $total,
                'pages' => $limitNum > 0 ? max(1, (int) ceil($total / $limitNum)) : 1,
            ],
        ]);
    }

    /**
     * GET /api/v1/sales/history/search
     */
    public function search(Request $request): JsonResponse
    {
        $term = trim((string) ($request->query('q') ?? $request->query('search') ?? ''));
        if ($term === '') {
            return ApiResponse::error('Search term cannot be empty', ['Query parameter required'], 400);
        }

        $limit = min(100, max(1, (int) $request->query('limit', 20)));
        $builder = Sale::query()->with(['items', 'invoice']);
        self::applySalesFilters($builder, $request);

        $results = $builder
            ->orderByDesc('sale_date_time')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Sale $s) => $s->toApiArray())
            ->values()
            ->all();

        return ApiResponse::success("Found ".count($results)." sales matching '{$term}'", [
            'results' => $results,
            'count' => count($results),
            'searchTerm' => $term,
        ]);
    }

    /**
     * GET /api/v1/sales/history/today
     */
    public function today(): JsonResponse
    {
        $todayStart = now()->startOfDay();
        $salesToday = Sale::query()
            ->with(['items', 'invoice'])
            ->where('sale_date_time', '>=', $todayStart)
            ->orderByDesc('sale_date_time')
            ->orderByDesc('id')
            ->get();

        $totalRevenue = round((float) $salesToday->sum('final_amount'), 2);
        $totalDiscount = round((float) $salesToday->sum('total_discount'), 2);
        $cashRevenue = round((float) $salesToday->where('payment_method', 'Cash')->sum('final_amount'), 2);
        $cardRevenue = round((float) $salesToday->where('payment_method', 'Card')->sum('final_amount'), 2);

        $mapped = $salesToday->map(fn (Sale $s) => $s->toApiArray())->values()->all();

        return ApiResponse::success("Today's sales history retrieved successfully", [
            'sales' => $mapped,
            'count' => count($mapped),
            'summary' => [
                'totalRevenue' => $totalRevenue,
                'totalDiscount' => $totalDiscount,
                'cashRevenue' => $cashRevenue,
                'cardRevenue' => $cardRevenue,
                'count' => count($mapped),
            ],
        ]);
    }

    /**
     * GET /api/v1/sales/history/{id}
     */
    public function show(string $id): JsonResponse
    {
        $query = Sale::query()->with(['items', 'invoice']);
        $sale = is_numeric($id) ? (clone $query)->find((int) $id) : null;

        if (! $sale) {
            $sale = $query->where('invoice_number', strtoupper(trim($id)))->first();
        }

        if (! $sale) {
            return ApiResponse::error("Sale history record '{$id}' not found", ['No matching sale found'], 404);
        }

        $saleArr = $sale->toApiArray();

        return ApiResponse::success('Sale history detail retrieved successfully', [
            'sale' => $saleArr,
            'saleItems' => $saleArr['items'],
            'invoice' => $sale->invoice ? $sale->invoice->toApiArray() : null,
        ]);
    }

    /**
     * PUT/PATCH /api/v1/sales/{id}
     * Compliance immutability guard: completed sales cannot be edited directly.
     */
    public function blockModification(): JsonResponse
    {
        return ApiResponse::error(
            'Modification Prohibited: Completed sales records cannot be edited directly. Pharmacy regulatory compliance requires using an authorized correction, return, or refund workflow.',
            ['Editing completed sales is not permitted'],
            403
        );
    }

    /**
     * DELETE /api/v1/sales/{id}
     * Compliance immutability guard: completed sales cannot be deleted directly.
     */
    public function blockDeletion(): JsonResponse
    {
        return ApiResponse::error(
            'Deletion Prohibited: Completed sales and audit histories cannot be deleted. Any inventory adjustment must be processed through an authorized refund or stock reconciliation record.',
            ['Direct deletion of sales records is prohibited'],
            403
        );
    }
}
