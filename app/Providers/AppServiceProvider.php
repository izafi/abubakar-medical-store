<?php

namespace App\Providers;

use App\Constants\PharmacyConstants;
use App\Models\Batch;
use App\Models\Setting;
use App\Support\ApiResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Enforce strict MySQL-only rule: disable framework-merged sqlite connection
        config(['database.connections.sqlite' => null]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerRateLimiters();
        $this->registerBladeDirectives();
        $this->registerSharedViewComposer();
    }

    /**
     * Login rate limiter matching backEnd/middleware/rateLimiter.js (10 attempts / 15 mins per IP).
     */
    protected function registerRateLimiters(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinutes(15, 10)
                ->by($request->ip())
                ->response(function () {
                    return ApiResponse::error(
                        'Too many authentication attempts from this IP address. Please try again after 15 minutes.',
                        ['Rate limit exceeded. Temporary lock in place for security.'],
                        429
                    );
                });
        });
    }

    /**
     * Register @admin and @permission($module, $action) Blade directives.
     */
    protected function registerBladeDirectives(): void
    {
        Blade::if('admin', function (): bool {
            $user = Auth::user();
            if ($user) {
                if (method_exists($user, 'isAdmin')) {
                    return (bool) $user->isAdmin();
                }

                return ($user->role ?? null) === PharmacyConstants::USER_ROLES['ADMIN'];
            }

            try {
                if (! Schema::hasTable('employees')) {
                    return true;
                }
            } catch (Throwable) {
                return true;
            }

            return false;
        });

        Blade::if('permission', function (string $module, string $action = 'view'): bool {
            $user = Auth::user();
            if ($user) {
                if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
                    return true;
                }
                if (($user->role ?? null) === PharmacyConstants::USER_ROLES['ADMIN']) {
                    return true;
                }
                if (method_exists($user, 'hasPermission')) {
                    return (bool) $user->hasPermission($module, $action);
                }

                return (bool) (PharmacyConstants::DEFAULT_EMPLOYEE_PERMISSIONS[$module][$action] ?? false);
            }

            try {
                if (! Schema::hasTable('employees')) {
                    return true;
                }
            } catch (Throwable) {
                return true;
            }

            return false;
        });
    }

    /**
     * Share $storeSettings and $inventoryAnalytics globally across all Blade views.
     * Memoized once per HTTP request and computed via a single conditional MySQL query
     * so nested Blade partials/components incur zero duplicate DB queries.
     */
    protected function registerSharedViewComposer(): void
    {
        View::composer('*', function ($view): void {
            $request = request();

            $storeSettings = $request->attributes->get('_abm_store_settings');
            if (! $storeSettings) {
                $storeSettings = Setting::current();
                $request->attributes->set('_abm_store_settings', $storeSettings);
            }

            $analytics = $request->attributes->get('_abm_inventory_analytics');
            if (! $analytics) {
                $analytics = (object) [
                    'lowStockCount' => 0,
                    'expiringSoonCount' => 0,
                    'expiredCount' => 0,
                    'totalAlerts' => 0,
                ];

                try {
                    if (class_exists(Batch::class)) {
                        $todayDate = now()->startOfDay()->toDateString();
                        $nearDate = now()->startOfDay()->addDays((int) $storeSettings->near_expiry_days)->toDateString();
                        $lowThreshold = (int) $storeSettings->low_stock_threshold;

                        $row = DB::table('batches')
                            ->leftJoin('medicines', 'batches.medicine_id', '=', 'medicines.id')
                            ->selectRaw('
                                COALESCE(SUM(CASE WHEN batches.expiry_date < ? THEN 1 ELSE 0 END), 0) AS expired,
                                COALESCE(SUM(CASE WHEN batches.quantity > 0 AND batches.expiry_date >= ? AND batches.expiry_date <= ? THEN 1 ELSE 0 END), 0) AS expiring_soon,
                                COALESCE(SUM(CASE WHEN batches.quantity > 0 AND batches.expiry_date > ? AND batches.quantity <= COALESCE(medicines.min_stock_alert, ?) THEN 1 ELSE 0 END), 0) AS low_stock
                            ', [$todayDate, $todayDate, $nearDate, $nearDate, $lowThreshold])
                            ->first();

                        $lowStock = (int) ($row->low_stock ?? 0);
                        $expiringSoon = (int) ($row->expiring_soon ?? 0);
                        $expired = (int) ($row->expired ?? 0);

                        $analytics = (object) [
                            'lowStockCount' => $lowStock,
                            'expiringSoonCount' => $expiringSoon,
                            'expiredCount' => $expired,
                            'totalAlerts' => $lowStock + $expiringSoon + $expired,
                        ];
                    }
                } catch (Throwable) {
                    // Fallback gracefully during pre-migration CLI commands
                }

                $request->attributes->set('_abm_inventory_analytics', $analytics);
            }

            $view->with('storeSettings', $storeSettings);
            $view->with('inventoryAnalytics', $analytics);
        });
    }
}
