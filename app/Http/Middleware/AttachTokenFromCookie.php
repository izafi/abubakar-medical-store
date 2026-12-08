<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows HTTP-only `token` cookies issued by POST /api/v1/auth/login
 * to authenticate seamlessly via Sanctum Bearer token resolution.
 */
class AttachTokenFromCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->bearerToken() && $request->hasCookie('token')) {
            $cookieToken = trim((string) $request->cookie('token'));
            if ($cookieToken !== '') {
                $request->headers->set('Authorization', 'Bearer '.$cookieToken);
            }
        }

        return $next($request);
    }
}
