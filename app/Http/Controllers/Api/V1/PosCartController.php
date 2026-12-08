<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\PosCart;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PosCartController extends Controller
{
    /**
     * GET /api/v1/pos/cart
     * Return the authenticated employee's persisted MySQL POS cart items.
     */
    public function show(Request $request): JsonResponse
    {
        $employee = $request->user() ?? Auth::user();
        if (! $employee instanceof Employee) {
            return ApiResponse::error('Unauthenticated', ['Authentication required'], 401);
        }

        $cart = PosCart::query()->where('employee_id', $employee->id)->first();

        return ApiResponse::success('POS cart retrieved successfully', [
            'items' => is_array($cart?->items) ? array_values($cart->items) : [],
        ]);
    }

    /**
     * PUT /api/v1/pos/cart
     * Persist the authenticated employee's POS cart items in MySQL.
     */
    public function update(Request $request): JsonResponse
    {
        $employee = $request->user() ?? Auth::user();
        if (! $employee instanceof Employee) {
            return ApiResponse::error('Unauthenticated', ['Authentication required'], 401);
        }

        $validated = $request->validate([
            'items' => ['present', 'array', 'max:200'],
        ]);

        $items = array_values($validated['items']);

        PosCart::query()->updateOrCreate(
            ['employee_id' => $employee->id],
            ['items' => $items]
        );

        return ApiResponse::success('POS cart saved successfully', [
            'items' => $items,
        ]);
    }

    /**
     * DELETE /api/v1/pos/cart
     * Clear the authenticated employee's persisted POS cart in MySQL.
     */
    public function destroy(Request $request): JsonResponse
    {
        $employee = $request->user() ?? Auth::user();
        if (! $employee instanceof Employee) {
            return ApiResponse::error('Unauthenticated', ['Authentication required'], 401);
        }

        PosCart::query()->where('employee_id', $employee->id)->delete();

        return ApiResponse::success('POS cart cleared successfully', [
            'items' => [],
        ]);
    }
}
