<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckModulePermission
{
    public function handle(Request $request, Closure $next, string $module, string $action = 'view'): Response
    {
        $user = $request->user() ?? Auth::user();
        $isJson = $request->is('api/*') || $request->expectsJson();

        if (! $user instanceof Employee) {
            if ($isJson) {
                return ApiResponse::error(
                    'Authentication required before checking permissions.',
                    ['Unauthenticated request'],
                    401
                );
            }

            return redirect('/');
        }

        if (! $user->isActive()) {
            $msg = 'Account suspended: Your employee profile is inactive.';

            return $isJson
                ? ApiResponse::error($msg, ['Employee status is Inactive'], 403)
                : response()->view('pages.access-denied', ['moduleName' => ucfirst($module), 'message' => $msg], 403);
        }

        if ($user->isAdmin() || $user->hasPermission($module, $action)) {
            return $next($request);
        }

        $msg = "Access Denied: You lack '{$action}' authorization on the '{$module}' module.";

        if ($isJson) {
            return ApiResponse::error($msg, ["Required permission: {$module}.{$action}"], 403);
        }

        $titles = [
            'medicines' => 'Medicines Management',
            'inventory' => 'Inventory & Stock Control',
            'sales' => 'Sales & POS Billing',
            'employees' => 'Employees & Permissions',
            'reports' => 'Financial Reports',
        ];

        return response()->view('pages.access-denied', [
            'moduleName' => $titles[$module] ?? ucfirst($module),
            'message' => null,
        ], 403);
    }
}
