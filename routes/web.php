<?php

use App\Http\Controllers\Web\AuthWebController;
use App\Http\Controllers\Web\CounterWebController;
use App\Http\Controllers\Web\DashboardWebController;
use App\Http\Controllers\Web\EmployeeWebController;
use App\Http\Controllers\Web\InventoryWebController;
use App\Http\Controllers\Web\MedicineWebController;
use App\Http\Controllers\Web\PosWebController;
use App\Http\Controllers\Web\ReportsWebController;
use App\Http\Controllers\Web\SalesHistoryWebController;
use App\Http\Controllers\Web\SettingsWebController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Abu Bakar Medical Store — Web Application Routes (Blade Frontend)
|--------------------------------------------------------------------------
| Role-based root landing rule (mirrors admin/src/App.jsx RoleBasedLanding):
| - Logged-in Employees (non-Admin) redirect directly to Billing & POS (/pos)
| - Administrators (and initial setup preview) land on Medicine Counter
*/

Route::get('/login', [AuthWebController::class, 'showLogin'])
    ->name('login');

Route::get('/', [CounterWebController::class, 'home'])
    ->middleware(['auth', 'active.employee'])
    ->name('home');

Route::get('/counter', [CounterWebController::class, 'index'])
    ->middleware(['auth', 'active.employee'])
    ->name('counter');

Route::get('/medicines', [MedicineWebController::class, 'index'])
    ->middleware(['auth', 'active.employee', 'permission:medicines,view'])
    ->name('medicines.index');

Route::get('/inventory', [InventoryWebController::class, 'index'])
    ->middleware(['auth', 'active.employee', 'permission:inventory,view'])
    ->name('inventory.index');

Route::get('/pos', [PosWebController::class, 'index'])
    ->middleware(['auth', 'active.employee', 'permission:sales,view'])
    ->name('pos.index');

Route::get('/sales', [SalesHistoryWebController::class, 'index'])
    ->middleware(['auth', 'active.employee', 'permission:sales,view'])
    ->name('sales.index');

Route::get('/dashboard', [DashboardWebController::class, 'index'])
    ->middleware(['auth', 'active.employee'])
    ->name('dashboard');

Route::get('/employees', [EmployeeWebController::class, 'index'])
    ->middleware(['auth', 'active.employee', 'permission:employees,view'])
    ->name('employees.index');

Route::get('/reports', [ReportsWebController::class, 'index'])
    ->middleware(['auth', 'active.employee', 'permission:reports,view'])
    ->name('reports.index');

Route::get('/settings', [SettingsWebController::class, 'index'])
    ->middleware(['auth', 'active.employee', 'require.admin'])
    ->name('settings.index');
