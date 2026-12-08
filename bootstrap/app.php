<?php

use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Redirect unauthenticated browser visitors to the dedicated /login page
        $middleware->redirectGuestsTo('/login');

        // Enable stateful session + CSRF authentication on /api/* for Blade fetch() calls
        $middleware->statefulApi();
        $middleware->encryptCookies(except: ['token']);
        $middleware->prependToGroup('api', \App\Http\Middleware\AttachTokenFromCookie::class);

        $middleware->alias([
            'active.employee' => \App\Http\Middleware\EnsureActiveEmployee::class,
            'require.admin' => \App\Http\Middleware\RequireAdmin::class,
            'permission' => \App\Http\Middleware\CheckModulePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $isApiOrJson = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $isApiOrJson($request),
        );

        // 1. Validation Errors (422)
        $exceptions->render(function (ValidationException $e, Request $request) use ($isApiOrJson) {
            if (! $isApiOrJson($request)) {
                return null;
            }

            $formattedErrors = [];
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $msg) {
                    $formattedErrors[] = [
                        'field' => $field,
                        'message' => $msg,
                    ];
                }
            }

            $firstMessage = $formattedErrors[0]['message'] ?? 'Validation failed. Please verify input fields.';

            return ApiResponse::error(
                $firstMessage,
                $formattedErrors,
                $e->status ?? 422
            );
        });

        // 2. Unauthenticated Errors (401)
        $exceptions->render(function (AuthenticationException $e, Request $request) use ($isApiOrJson) {
            if (! $isApiOrJson($request)) {
                return null;
            }

            return ApiResponse::error(
                $e->getMessage() ?: 'Authentication required. Please log in to continue.',
                ['Unauthenticated request'],
                401
            );
        });

        // 3. Forbidden / Access Denied Errors (403)
        $exceptions->render(function (AccessDeniedHttpException|AuthorizationException $e, Request $request) use ($isApiOrJson) {
            if (! $isApiOrJson($request)) {
                return null;
            }

            $msg = $e->getMessage() ?: 'Access Denied: Insufficient permissions for this module.';

            return ApiResponse::error($msg, [$msg], 403);
        });

        // 4. Model / Route Not Found Errors (404)
        $exceptions->render(function (NotFoundHttpException|ModelNotFoundException $e, Request $request) use ($isApiOrJson) {
            if (! $isApiOrJson($request)) {
                return null;
            }

            if ($e instanceof ModelNotFoundException || $e->getPrevious() instanceof ModelNotFoundException) {
                return ApiResponse::error(
                    'Requested resource not found.',
                    ['No record matches the given identifier'],
                    404
                );
            }

            $msg = "API endpoint not found: {$request->method()} /{$request->path()}";

            return ApiResponse::error($msg, [$msg], 404);
        });

        // 5. Method Not Allowed (405)
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) use ($isApiOrJson) {
            if (! $isApiOrJson($request)) {
                return null;
            }

            $msg = "HTTP method {$request->method()} is not allowed for /{$request->path()}.";

            return ApiResponse::error($msg, [$msg], 405);
        });

        // 6. MySQL Duplicate Entry Constraint (1062 -> 409 Conflict)
        $exceptions->render(function (QueryException $e, Request $request) use ($isApiOrJson) {
            if (! $isApiOrJson($request)) {
                return null;
            }

            $driverCode = $e->errorInfo[1] ?? null;
            if ((int) $driverCode === 1062) {
                return ApiResponse::error(
                    'Duplicate record value entered: a record with this unique identifier already exists.',
                    ['Duplicate unique key constraint violation'],
                    409
                );
            }

            $message = config('app.debug')
                ? "Database error: {$e->getMessage()}"
                : 'A database error occurred while processing your request.';

            return ApiResponse::error($message, ['Database query error'], 500);
        });

        // 7. Generic HTTP & Unexpected Exceptions for API
        $exceptions->render(function (Throwable $e, Request $request) use ($isApiOrJson) {
            if (! $isApiOrJson($request)) {
                return null;
            }

            $statusCode = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
            $message = ($statusCode < 500 || config('app.debug'))
                ? ($e->getMessage() ?: 'Operation failed')
                : 'Internal server error';

            return ApiResponse::error($message, [$message], $statusCode);
        });
    })->create();
