<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    /**
     * Base /api/v1 operational index matching backEnd/routes/index.js.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Abu Bakar Medical Store API v1 Operational',
            'version' => '1.0.0',
            'endpoints' => [
                'health' => '/api/v1/health',
                'auth' => '/api/v1/auth',
                'employees' => '/api/v1/employees',
                'permissions' => '/api/v1/permissions',
                'medicines' => '/api/v1/medicines',
                'batches' => '/api/v1/batches',
                'inventory' => '/api/v1/inventory',
                'sales' => '/api/v1/sales',
                'invoices' => '/api/v1/invoices',
                'dashboard' => '/api/v1/dashboard',
                'reports' => '/api/v1/reports',
                'settings' => '/api/v1/settings',
            ],
        ], 200);
    }

    /**
     * Live server & MySQL database connectivity check matching backEnd/controller/healthController.js.
     */
    public function health(): JsonResponse
    {
        $isDbHealthy = false;
        $dbStatus = 'disconnected';
        $dbName = null;
        $dbHost = null;
        $dbVersion = null;
        $dbDriver = config('database.default');

        try {
            $connection = DB::connection('mysql');
            $connection->getPdo();
            $versionRow = $connection->selectOne('SELECT VERSION() AS version');

            $isDbHealthy = true;
            $dbStatus = 'connected';
            $dbName = $connection->getDatabaseName();
            $dbHost = $connection->getConfig('host');
            $dbVersion = $versionRow->version ?? null;
        } catch (Throwable $e) {
            $isDbHealthy = false;
            $dbStatus = 'disconnected';
        }

        $uptimeSeconds = defined('LARAVEL_START')
            ? max(0, (int) round(microtime(true) - LARAVEL_START))
            : 0;

        $healthData = [
            'service' => 'Abu Bakar Medical Store API',
            'framework' => 'Laravel ' . app()->version(),
            'environment' => config('app.env', 'local'),
            'timestamp' => now()->toIso8601String(),
            'requestElapsed' => "{$uptimeSeconds}s",
            'database' => [
                'driver' => $dbDriver,
                'status' => $dbStatus,
                'connected' => $isDbHealthy,
                'name' => $dbName,
                'host' => $dbHost,
                'version' => $dbVersion,
            ],
            'memoryUsage' => [
                'usedMB' => round(memory_get_usage(true) / 1024 / 1024, 2),
                'peakMB' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
            ],
        ];

        $statusCode = $isDbHealthy ? 200 : 503;
        $message = $isDbHealthy
            ? 'All system components operational.'
            : 'System degraded: MySQL database is not connected.';

        return ApiResponse::success($message, $healthData, $statusCode);
    }
}
