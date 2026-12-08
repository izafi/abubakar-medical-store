<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequireAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user() ?? Auth::user();
        $isJson = $request->is('api/*') || $request->expectsJson();

        if (! $user instanceof Employee) {
            if ($isJson) {
                return ApiResponse::error(
                    'Authentication required before checking administrator privileges.',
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
                : response()->view('pages.access-denied', ['moduleName' => 'Administrator Controls', 'message' => $msg], 403);
        }

        if (! $user->isAdmin()) {
            $msg = 'Access Denied: Administrator role privileges required.';

            return $isJson
                ? ApiResponse::error($msg, ['Forbidden operation for standard employees.'], 403)
                : response()->view('pages.access-denied', ['moduleName' => 'Administrator Controls', 'message' => null], 403);
        }

        return $next($request);
    }
}
