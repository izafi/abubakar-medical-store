<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Setting;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    protected const SORT_COLUMN_MAP = [
        'invoiceDate' => 'invoice_date',
        'invoice_date' => 'invoice_date',
        'invoiceNumber' => 'invoice_number',
        'invoice_number' => 'invoice_number',
        'grandTotal' => 'grand_total',
        'grand_total' => 'grand_total',
        'patientName' => 'patient_name',
        'patient_name' => 'patient_name',
        'createdAt' => 'created_at',
        'created_at' => 'created_at',
    ];

    /**
     * GET /api/v1/invoices/recent
     */
    public function recent(Request $request): JsonResponse
    {
        $limit = max(1, min(50, (int) $request->query('limit', 5)));
        $store = Setting::current();

        $invoices = Invoice::query()
            ->with('sale.items')
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Invoice $inv) => $inv->toApiArray($store))
            ->values()
            ->all();

        return ApiResponse::success('Recent invoices retrieved', $invoices);
    }

    /**
     * GET /api/v1/invoices/number/{invoiceNumber}
     */
    public function byNumber(string $invoiceNumber): JsonResponse
    {
        $invNumber = strtoupper(trim($invoiceNumber));
        $invoice = Invoice::query()
            ->with('sale.items')
            ->where('invoice_number', $invNumber)
            ->first();

        if (! $invoice) {
            return ApiResponse::error(
                "Invoice #{$invNumber} not found",
                ["No invoice found with number: {$invNumber}"],
                404
            );
        }

        return ApiResponse::success(
            'Invoice retrieved successfully',
            $invoice->toApiArray(Setting::current())
        );
    }

    /**
     * GET /api/v1/invoices/sale/{saleId}
     */
    public function bySaleId(string $saleId): JsonResponse
    {
        $query = Invoice::query()->with('sale.items');

        if (is_numeric($saleId)) {
            $invoice = (clone $query)->where('sale_id', (int) $saleId)->first();
        } else {
            $invoice = (clone $query)->where('invoice_number', strtoupper(trim($saleId)))->first();
        }

        if (! $invoice) {
            return ApiResponse::error(
                "No invoice associated with sale ID '{$saleId}'",
                ['Sale ID not found or invoice not generated'],
                404
            );
        }

        return ApiResponse::success(
            'Invoice retrieved by saleId',
            $invoice->toApiArray(Setting::current())
        );
    }

    /**
     * GET /api/v1/invoices
     */
    public function index(Request $request): JsonResponse
    {
        $queryStr = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));
        $employee = $request->query('employee');
        $employeeId = $request->query('employeeId');
        $paymentMethod = $request->query('paymentMethod');
        $status = $request->query('status');
        $dateRange = $request->query('dateRange');
        $startDate = $request->query('startDate');
        $endDate = $request->query('endDate');
        $sortByInput = (string) $request->query('sortBy', 'invoiceDate');
        $sortOrderInput = strtolower((string) $request->query('sortOrder', 'desc'));
        $pageNum = max(1, (int) $request->query('page', 1));
        $limitParam = $request->query('limit');

        $builder = Invoice::query()->with('sale.items');

        if ($queryStr !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $queryStr).'%';
            $builder->where(function ($q) use ($like): void {
                $q->where('invoice_number', 'like', $like)
                    ->orWhere('patient_name', 'like', $like)
                    ->orWhere('doctor_name', 'like', $like)
                    ->orWhere('employee_name', 'like', $like)
                    ->orWhere('prescription_ref', 'like', $like)
                    ->orWhereHas('sale.items', function ($iq) use ($like): void {
                        $iq->where('medicine_name', 'like', $like)
                            ->orWhere('batch_number', 'like', $like);
                    });
            });
        }

        if ($employee !== null && $employee !== '' && strtolower((string) $employee) !== 'all') {
            $empTrim = trim((string) $employee);
            $builder->where(function ($q) use ($empTrim): void {
                $q->whereRaw('LOWER(employee_name) = ?', [strtolower($empTrim)])
                    ->orWhere('employee_id', $empTrim);
            });
        }

        if ($employeeId !== null && $employeeId !== '' && strtolower((string) $employeeId) !== 'all') {
            $builder->where('employee_id', trim((string) $employeeId));
        }

        if ($paymentMethod !== null && $paymentMethod !== '' && strtolower((string) $paymentMethod) !== 'all') {
            $builder->where('payment_method', trim((string) $paymentMethod));
        }

        if ($status !== null && $status !== '' && strtolower((string) $status) !== 'all') {
            $builder->where('status', trim((string) $status));
        }

        if ($dateRange !== null && $dateRange !== '' && strtolower((string) $dateRange) !== 'all') {
            $todayStart = now()->startOfDay();
            if ($dateRange === 'today') {
                $builder->where('invoice_date', '>=', $todayStart);
            } elseif ($dateRange === 'yesterday') {
                $builder->where('invoice_date', '>=', $todayStart->copy()->subDay())
                    ->where('invoice_date', '<', $todayStart);
            } elseif ($dateRange === 'week' || $dateRange === '7days') {
                $builder->where('invoice_date', '>=', $todayStart->copy()->subDays(7));
            } elseif ($dateRange === 'month' || $dateRange === '30days' || $dateRange === 'this_month') {
                $builder->where('invoice_date', '>=', now()->startOfMonth());
            }
        } elseif ($startDate || $endDate) {
            if ($startDate) {
                $builder->where('invoice_date', '>=', \Carbon\Carbon::parse($startDate)->startOfDay());
            }
            if ($endDate) {
                $builder->where('invoice_date', '<=', \Carbon\Carbon::parse($endDate)->endOfDay());
            }
        }

        $sortColumn = self::SORT_COLUMN_MAP[$sortByInput] ?? 'invoice_date';
        $sortDir = $sortOrderInput === 'asc' ? 'asc' : 'desc';

        $total = (clone $builder)->count();
        $builder->orderBy($sortColumn, $sortDir)->orderByDesc('id');

        $isPaginated = $limitParam !== null && $limitParam !== 'all' && (int) $limitParam > 0;
        $limitNum = $isPaginated ? (int) $limitParam : 0;

        if ($limitNum > 0) {
            $builder->skip(($pageNum - 1) * $limitNum)->take($limitNum);
        }

        $store = Setting::current();
        $invoices = $builder->get()->map(fn (Invoice $inv) => $inv->toApiArray($store))->values()->all();

        $totalPages = $limitNum > 0 ? max(1, (int) ceil($total / $limitNum)) : 1;

        return response()->json([
            'success' => true,
            'message' => 'Invoices retrieved successfully',
            'data' => $invoices,
            'store' => [
                'name' => $store->store_name,
                'address' => $store->address,
                'phone' => $store->phone,
            ],
            'pagination' => [
                'total' => $total,
                'page' => $pageNum,
                'limit' => $limitNum > 0 ? $limitNum : $total,
                'pages' => $totalPages,
            ],
        ]);
    }

    /**
     * GET /api/v1/invoices/{id}
     */
    public function show(string $id): JsonResponse
    {
        $query = Invoice::query()->with('sale.items');
        $invoice = is_numeric($id) ? (clone $query)->find((int) $id) : null;

        if (! $invoice) {
            $invoice = $query->where('invoice_number', strtoupper(trim($id)))->first();
        }

        if (! $invoice) {
            return ApiResponse::error(
                "Invoice '{$id}' not found",
                ['No matching invoice record found'],
                404
            );
        }

        return ApiResponse::success(
            'Invoice details retrieved successfully',
            $invoice->toApiArray(Setting::current())
        );
    }
}
