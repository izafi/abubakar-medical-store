<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveEmployee
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user() ?? Auth::user();
        $isJson = $request->is('api/*') || $request->expectsJson();

        if (! $user instanceof Employee) {
            if ($isJson) {
                return ApiResponse::error(
                    'Authentication required: Please log in to access this resource.',
                    ['Unauthenticated request'],
                    401
                );
            }

            return redirect('/')->with('auth_required', true);
        }

        if (! $user->isActive()) {
            // Revoke Sanctum token if present
            $accessToken = $user->currentAccessToken();
            if ($accessToken instanceof PersonalAccessToken) {
                $accessToken->delete();
            }

            // Invalidate web session if active
            if (Auth::guard('web')->check()) {
                Auth::guard('web')->logout();
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }
            }

            $msg = 'Account suspended: Your employee profile has been deactivated. Please contact your pharmacy administrator.';

            if ($isJson) {
                return ApiResponse::error($msg, ['Employee status is Inactive'], 403);
            }

            return response()->view('pages.access-denied', [
                'moduleName' => 'Pharmacy Workspace',
                'message' => $msg,
            ], 403);
        }

        return $next($request);
    }
}
