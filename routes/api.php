<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BatchController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\InventoryController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\MedicineController;
use App\Http\Controllers\Api\V1\MedicineCounterController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\PosCartController;
use App\Http\Controllers\Api\V1\ReportsController;
use App\Http\Controllers\Api\V1\SalesController;
use App\Http\Controllers\Api\V1\SalesHistoryController;
use App\Http\Controllers\Api\V1\SettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Abu Bakar Medical Store — API v1 Master Routes (/api/v1/*)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function (): void {
    // 0. Base Index & Health Check
    Route::get('/', [HealthController::class, 'index'])->name('api.v1.index');
    Route::get('/health', [HealthController::class, 'health'])->name('api.v1.health');

    // 1. Authentication Routes (/api/v1/auth/*)
    Route::prefix('auth')->group(function (): void {
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:login')
            ->name('api.v1.auth.login');
        Route::post('/verify-login', [AuthController::class, 'verifyLogin'])
            ->middleware('throttle:login')
            ->name('api.v1.auth.verify-login');
        Route::post('/resend-verification', [AuthController::class, 'resendVerification'])
            ->middleware('throttle:login')
            ->name('api.v1.auth.resend-verification');
        Route::post('/logout', [AuthController::class, 'logout'])
            ->name('api.v1.auth.logout');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])
            ->name('api.v1.auth.forgot-password');
        Route::get('/demo-accounts', [AuthController::class, 'demoAccounts'])
            ->name('api.v1.auth.demo-accounts');
        Route::post('/register', [AuthController::class, 'register'])
            ->name('api.v1.auth.register');

        Route::middleware(['auth:sanctum', 'active.employee'])->group(function (): void {
            Route::get('/me', [AuthController::class, 'me'])
                ->name('api.v1.auth.me');
            Route::post('/verify-password', [AuthController::class, 'verifyPassword'])
                ->name('api.v1.auth.verify-password');
            Route::post('/change-password', [AuthController::class, 'changePassword'])
                ->name('api.v1.auth.change-password');
            Route::put('/preferences', [AuthController::class, 'updatePreferences'])
                ->name('api.v1.auth.preferences');
        });
    });

    // 2. Employee Management Routes (/api/v1/employees/*)
    Route::prefix('employees')
        ->middleware(['auth:sanctum', 'active.employee'])
        ->group(function (): void {
            Route::get('/', [EmployeeController::class, 'index'])
                ->middleware('permission:employees,view')
                ->name('api.v1.employees.index');
            Route::get('/{id}', [EmployeeController::class, 'show'])
                ->middleware('permission:employees,view')
                ->name('api.v1.employees.show');

            Route::middleware('require.admin')->group(function (): void {
                Route::post('/', [EmployeeController::class, 'store'])
                    ->name('api.v1.employees.store');
                Route::put('/{id}', [EmployeeController::class, 'update'])
                    ->name('api.v1.employees.update');
                Route::delete('/{id}', [EmployeeController::class, 'destroy'])
                    ->name('api.v1.employees.destroy');
                Route::patch('/{id}/status', [EmployeeController::class, 'toggleStatus'])
                    ->name('api.v1.employees.status');
            });
        });

    // 3. Role & Module Permission Matrix Routes (/api/v1/permissions/*)
    Route::prefix('permissions')
        ->middleware(['auth:sanctum', 'active.employee'])
        ->group(function (): void {
            Route::get('/', [PermissionController::class, 'index'])
                ->name('api.v1.permissions.index');
            Route::get('/{employeeId}', [PermissionController::class, 'show'])
                ->name('api.v1.permissions.show');
            Route::put('/{employeeId}', [PermissionController::class, 'update'])
                ->middleware('require.admin')
                ->name('api.v1.permissions.update');
        });

    // 4. Store & Inventory Settings Routes (/api/v1/settings/*)
    Route::prefix('settings')->group(function (): void {
        Route::get('/', [SettingsController::class, 'show'])
            ->name('api.v1.settings.show');

        Route::middleware(['auth:sanctum', 'active.employee', 'require.admin'])->group(function (): void {
            Route::put('/', [SettingsController::class, 'update'])
                ->name('api.v1.settings.update');
            Route::patch('/store', [SettingsController::class, 'updateStore'])
                ->name('api.v1.settings.store');
            Route::patch('/inventory', [SettingsController::class, 'updateInventory'])
                ->name('api.v1.settings.inventory');
            Route::post('/reset-demo-data', [SettingsController::class, 'resetDemoData'])
                ->name('api.v1.settings.reset');
        });
    });

    // 5. Medicines Catalog & Counter Routes (/api/v1/medicines/*)
    Route::prefix('medicines')->group(function (): void {
        // Static & Counter sub-paths MUST precede /{id}
        Route::get('/counter/catalog', [MedicineCounterController::class, 'catalog'])
            ->name('api.v1.medicines.counter.catalog');
        Route::get('/search', [MedicineCounterController::class, 'search'])
            ->name('api.v1.medicines.search');
        Route::get('/categories', [MedicineController::class, 'categories'])
            ->name('api.v1.medicines.categories');
        Route::get('/types', [MedicineController::class, 'types'])
            ->name('api.v1.medicines.types');

        // Counter Details & FEFO Batch Selection (before /{id})
        Route::get('/{id}/details', [MedicineCounterController::class, 'details'])
            ->name('api.v1.medicines.details');
        Route::get('/{id}/available-batches', [MedicineCounterController::class, 'availableBatches'])
            ->name('api.v1.medicines.available-batches');

        // Core Read Endpoints
        Route::get('/', [MedicineController::class, 'index'])
            ->name('api.v1.medicines.index');
        Route::get('/{id}', [MedicineController::class, 'show'])
            ->name('api.v1.medicines.show');

        // Protected Mutation Endpoints
        Route::middleware(['auth:sanctum', 'active.employee'])->group(function (): void {
            Route::post('/', [MedicineController::class, 'store'])
                ->middleware('permission:medicines,add')
                ->name('api.v1.medicines.store');
            Route::put('/{id}', [MedicineController::class, 'update'])
                ->middleware('permission:medicines,edit')
                ->name('api.v1.medicines.update');
            Route::delete('/{id}', [MedicineController::class, 'destroy'])
                ->middleware('require.admin')
                ->name('api.v1.medicines.destroy');
        });
    });

    // 6. Batches Management Routes (/api/v1/batches/*)
    Route::prefix('batches')->group(function (): void {
        // Static sub-paths MUST precede /{id}
        Route::get('/near-expiry', [BatchController::class, 'nearExpiry'])
            ->name('api.v1.batches.near-expiry');
        Route::get('/expired', [BatchController::class, 'expired'])
            ->name('api.v1.batches.expired');
        Route::get('/medicine/{medicineId}', [BatchController::class, 'byMedicine'])
            ->name('api.v1.batches.by-medicine');

        // Core Read Endpoints
        Route::get('/', [BatchController::class, 'index'])
            ->name('api.v1.batches.index');
        Route::get('/{id}', [BatchController::class, 'show'])
            ->name('api.v1.batches.show');

        // Protected Mutation Endpoints
        Route::middleware(['auth:sanctum', 'active.employee'])->group(function (): void {
            Route::post('/', [BatchController::class, 'store'])
                ->middleware('permission:inventory,add')
                ->name('api.v1.batches.store');
            Route::put('/{id}', [BatchController::class, 'update'])
                ->middleware('permission:inventory,edit')
                ->name('api.v1.batches.update');
            Route::delete('/{id}', [BatchController::class, 'destroy'])
                ->middleware('require.admin')
                ->name('api.v1.batches.destroy');
        });
    });

    // 7. Inventory & Stock Control Routes (/api/v1/inventory/*)
    Route::prefix('inventory')->group(function (): void {
        // Summary & Analytics Read Endpoints
        Route::get('/summary', [InventoryController::class, 'summary'])
            ->name('api.v1.inventory.summary');
        Route::get('/dashboard', [InventoryController::class, 'summary'])
            ->name('api.v1.inventory.dashboard');
        Route::get('/low-stock', [InventoryController::class, 'lowStock'])
            ->name('api.v1.inventory.low-stock');
        Route::get('/out-of-stock', [InventoryController::class, 'outOfStock'])
            ->name('api.v1.inventory.out-of-stock');
        Route::get('/near-expiry', [InventoryController::class, 'nearExpiry'])
            ->name('api.v1.inventory.near-expiry');
        Route::get('/expired', [InventoryController::class, 'expired'])
            ->name('api.v1.inventory.expired');
        Route::get('/categories', [InventoryController::class, 'categories'])
            ->name('api.v1.inventory.categories');
        Route::get('/', [InventoryController::class, 'index'])
            ->name('api.v1.inventory.index');

        // Protected Audit History & Atomic Stock Adjustment Endpoints
        Route::middleware(['auth:sanctum', 'active.employee'])->group(function (): void {
            Route::get('/history', [InventoryController::class, 'history'])
                ->middleware('permission:inventory,view')
                ->name('api.v1.inventory.history');
            Route::get('/stock-history', [InventoryController::class, 'history'])
                ->middleware('permission:inventory,view')
                ->name('api.v1.inventory.stock-history');
            Route::get('/history/{batchId}', [InventoryController::class, 'historyByBatch'])
                ->middleware('permission:inventory,view')
                ->name('api.v1.inventory.history-by-batch');

            Route::post('/add-stock', [InventoryController::class, 'addStock'])
                ->middleware('permission:inventory,edit')
                ->name('api.v1.inventory.add-stock');
            Route::post('/remove-stock', [InventoryController::class, 'removeStock'])
                ->middleware('permission:inventory,edit')
                ->name('api.v1.inventory.remove-stock');
            Route::put('/update-stock', [InventoryController::class, 'updateStock'])
                ->middleware('permission:inventory,edit')
                ->name('api.v1.inventory.update-stock');
            Route::post('/adjust-stock', [InventoryController::class, 'updateStock'])
                ->middleware('permission:inventory,edit')
                ->name('api.v1.inventory.adjust-stock');
        });
    });

    // 8. Sales, POS Checkout, History & Customer Returns (/api/v1/sales/*)
    Route::prefix('sales')
        ->middleware(['auth:sanctum', 'active.employee'])
        ->group(function (): void {
            // Sales History Sub-routes (static paths MUST precede /history/{id} & /{id})
            Route::get('/history/search', [SalesHistoryController::class, 'search'])
                ->middleware('permission:sales,view')
                ->name('api.v1.sales.history.search');
            Route::get('/history/today', [SalesHistoryController::class, 'today'])
                ->middleware('permission:sales,view')
                ->name('api.v1.sales.history.today');
            Route::get('/history/{id}', [SalesHistoryController::class, 'show'])
                ->middleware('permission:sales,view')
                ->name('api.v1.sales.history.show');
            Route::get('/history', [SalesHistoryController::class, 'index'])
                ->middleware('permission:sales,view')
                ->name('api.v1.sales.history');

            // Specific Summary & Today Sub-paths (BEFORE /{id})
            Route::get('/today', [SalesController::class, 'today'])
                ->middleware('permission:sales,view')
                ->name('api.v1.sales.today');
            Route::get('/summary', [SalesController::class, 'summary'])
                ->middleware('permission:sales,view')
                ->name('api.v1.sales.summary');

            // Core Read Endpoints
            Route::get('/', [SalesController::class, 'index'])
                ->middleware('permission:sales,view')
                ->name('api.v1.sales.index');
            Route::get('/{id}', [SalesController::class, 'show'])
                ->middleware('permission:sales,view')
                ->name('api.v1.sales.show');

            // Checkout, Sale Creation & Customer Return
            Route::post('/', [SalesController::class, 'store'])
                ->middleware('permission:sales,add')
                ->name('api.v1.sales.store');
            Route::post('/checkout', [SalesController::class, 'checkout'])
                ->middleware('permission:sales,add')
                ->name('api.v1.sales.checkout');
            Route::post('/return-item', [SalesController::class, 'returnItem'])
                ->middleware('permission:sales,add')
                ->name('api.v1.sales.return-item');

            // Compliance Immutability Guards (Block direct tampering with completed sales)
            Route::put('/{id}', [SalesHistoryController::class, 'blockModification'])
                ->name('api.v1.sales.block-put');
            Route::patch('/{id}', [SalesHistoryController::class, 'blockModification'])
                ->name('api.v1.sales.block-patch');
            Route::delete('/{id}', [SalesHistoryController::class, 'blockDeletion'])
                ->name('api.v1.sales.block-delete');
        });

    // 9. Invoices Routes (/api/v1/invoices/*)
    Route::prefix('invoices')->group(function (): void {
        Route::get('/recent', [InvoiceController::class, 'recent'])
            ->name('api.v1.invoices.recent');
        Route::get('/number/{invoiceNumber}', [InvoiceController::class, 'byNumber'])
            ->name('api.v1.invoices.by-number');
        Route::get('/sale/{saleId}', [InvoiceController::class, 'bySaleId'])
            ->name('api.v1.invoices.by-sale');
        Route::get('/', [InvoiceController::class, 'index'])
            ->name('api.v1.invoices.index');
        Route::get('/{id}', [InvoiceController::class, 'show'])
            ->name('api.v1.invoices.show');
    });

    // 10. Dashboard Analytics Routes (/api/v1/dashboard/*)
    Route::prefix('dashboard')->group(function (): void {
        Route::get('/summary', [DashboardController::class, 'summary'])
            ->name('api.v1.dashboard.summary');
        Route::get('/sales-chart', [DashboardController::class, 'salesChart'])
            ->name('api.v1.dashboard.sales-chart');
        Route::get('/purchases-chart', [DashboardController::class, 'purchasesChart'])
            ->name('api.v1.dashboard.purchases-chart');
        Route::get('/stock-by-category', [DashboardController::class, 'stockByCategory'])
            ->name('api.v1.dashboard.stock-by-category');
        Route::get('/recent-sales', [DashboardController::class, 'recentSales'])
            ->name('api.v1.dashboard.recent-sales');
        Route::get('/alerts', [DashboardController::class, 'alerts'])
            ->name('api.v1.dashboard.alerts');
        Route::get('/recent-activities', [DashboardController::class, 'recentActivities'])
            ->name('api.v1.dashboard.recent-activities');
        Route::get('/', [DashboardController::class, 'index'])
            ->name('api.v1.dashboard.index');
    });

    // 11. Financial & Operational Reports Routes (/api/v1/reports/*)
    Route::prefix('reports')
        ->middleware(['auth:sanctum', 'active.employee', 'permission:reports,view'])
        ->group(function (): void {
            // Specific Named Report Endpoints (MUST precede /{reportType})
            Route::get('/sales', [ReportsController::class, 'sales'])
                ->name('api.v1.reports.sales');
            Route::get('/revenue', [ReportsController::class, 'revenue'])
                ->name('api.v1.reports.revenue');
            Route::get('/best-selling-medicines', [ReportsController::class, 'bestSellingMedicines'])
                ->name('api.v1.reports.best-selling-medicines');
            Route::get('/inventory', [ReportsController::class, 'inventory'])
                ->name('api.v1.reports.inventory');
            Route::get('/stock-history', [ReportsController::class, 'stockHistory'])
                ->name('api.v1.reports.stock-history');
            Route::get('/category', [ReportsController::class, 'category'])
                ->name('api.v1.reports.category');

            // Backward-compatible Generic Report Fallback
            Route::get('/{reportType}', [ReportsController::class, 'generic'])
                ->name('api.v1.reports.generic');
        });

    // 12. API-Persisted POS Cart Routes (/api/v1/pos/cart)
    Route::prefix('pos/cart')
        ->middleware(['auth:sanctum', 'active.employee'])
        ->group(function (): void {
            Route::get('/', [PosCartController::class, 'show'])
                ->name('api.v1.pos.cart.show');
            Route::put('/', [PosCartController::class, 'update'])
                ->name('api.v1.pos.cart.update');
            Route::delete('/', [PosCartController::class, 'destroy'])
                ->name('api.v1.pos.cart.destroy');
        });
});
