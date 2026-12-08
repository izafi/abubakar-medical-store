<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Employee;
use App\Models\Medicine;
use App\Models\StockHistory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardAnalyticsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dashboard_summary_charts_category_breakdown_alerts_and_master_endpoint(): void
    {
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        Sanctum::actingAs($admin);

        $medA = Medicine::query()->create([
            'medicine_id' => 'MED-8801',
            'name' => 'Dashboard Antibiotic',
            'generic_name' => 'Azithromycin',
            'strength' => '500mg',
            'type' => 'Tablet',
            'category' => 'Antibiotics',
            'selling_price' => 200.00,
            'purchase_price' => 150.00,
            'min_stock_alert' => 15,
            'is_active' => true,
        ]);

        $medB = Medicine::query()->create([
            'medicine_id' => 'MED-8802',
            'name' => 'Dashboard Vitamin',
            'generic_name' => 'Vitamin C',
            'strength' => '1000mg',
            'type' => 'Tablet',
            'category' => 'Vitamins & Supplements',
            'selling_price' => 50.00,
            'purchase_price' => 30.00,
            'min_stock_alert' => 15,
            'is_active' => true,
        ]);

        // Healthy batch for medA
        $batchA = Batch::query()->create([
            'medicine_id' => $medA->id,
            'medicine_code' => $medA->medicine_id,
            'batch_id' => 'BAT-8801-OK',
            'batch_number' => 'BN-DASH-OK',
            'manufacturing_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addMonths(12)->toDateString(),
            'purchase_price' => 150,
            'selling_price' => 200,
            'quantity' => 50,
        ]);

        // Low-stock & near-expiry batch for medB
        Batch::query()->create([
            'medicine_id' => $medB->id,
            'medicine_code' => $medB->medicine_id,
            'batch_id' => 'BAT-8802-LOW',
            'batch_number' => 'BN-DASH-LOW',
            'manufacturing_date' => now()->subMonths(10)->toDateString(),
            'expiry_date' => now()->addDays(20)->toDateString(),
            'purchase_price' => 30,
            'selling_price' => 50,
            'quantity' => 10,
        ]);

        // Expired batch for medB
        Batch::query()->create([
            'medicine_id' => $medB->id,
            'medicine_code' => $medB->medicine_id,
            'batch_id' => 'BAT-8802-EXP',
            'batch_number' => 'BN-DASH-EXP',
            'manufacturing_date' => now()->subMonths(24)->toDateString(),
            'expiry_date' => now()->subDays(3)->toDateString(),
            'purchase_price' => 30,
            'selling_price' => 50,
            'quantity' => 5,
        ]);

        // Record an inbound stock history entry today
        StockHistory::record(
            medicineCode: $medA->medicine_id,
            batchCode: $batchA->batch_id,
            previousQuantity: 0,
            changedQuantity: 50,
            newQuantity: 50,
            actionType: 'ADD',
            actor: $admin,
            reason: 'Dashboard test inflow'
        );

        // Complete a sale today (3 * 200 = 600)
        $this->postJson('/api/v1/sales', [
            'patientName' => 'Dashboard Customer',
            'paymentMethod' => 'Cash',
            'items' => [
                ['batchId' => $batchA->batch_id, 'quantity' => 3],
            ],
        ])->assertStatus(201);

        // 1. Summary endpoint
        $summaryRes = $this->getJson('/api/v1/dashboard/summary');
        $summaryRes->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'totalMedicines',
                    'totalStockUnits',
                    'todaySales',
                    'todayRevenue',
                    'todaySalesCount',
                    'monthlyRevenue',
                    'lowStockCount',
                    'expiredCount',
                    'nearExpiryCount',
                    'thresholds' => ['lowStockThreshold', 'nearExpiryDays'],
                ],
            ]);
        $this->assertGreaterThanOrEqual(600, $summaryRes->json('data.todayRevenue'));
        $this->assertGreaterThanOrEqual(1, $summaryRes->json('data.lowStockCount'));
        $this->assertGreaterThanOrEqual(1, $summaryRes->json('data.expiredCount'));
        $this->assertGreaterThanOrEqual(1, $summaryRes->json('data.nearExpiryCount'));

        // 2. Continuous 14-day sales chart
        $salesChartRes = $this->getJson('/api/v1/dashboard/sales-chart');
        $salesChartRes->assertStatus(200)
            ->assertJsonCount(14, 'data');
        $todayPoint = $salesChartRes->json('data.13');
        $this->assertSame(now()->toDateString(), $todayPoint['date']);
        $this->assertGreaterThanOrEqual(600, $todayPoint['revenue']);

        // 3. Continuous 14-day purchases / stock inflow chart
        $purchasesChartRes = $this->getJson('/api/v1/dashboard/purchases-chart');
        $purchasesChartRes->assertStatus(200)
            ->assertJsonCount(14, 'data');
        $todayInflow = $purchasesChartRes->json('data.13');
        $this->assertGreaterThanOrEqual(50, $todayInflow['units']);

        // 4. Stock by category SQL JOIN breakdown
        $catRes = $this->getJson('/api/v1/dashboard/stock-by-category');
        $catRes->assertStatus(200)
            ->assertJsonStructure(['data' => ['totalUnits', 'categories']]);
        $this->assertGreaterThanOrEqual(62, $catRes->json('data.totalUnits'));

        // 5. Recent sales, alerts, recent activities, and master /dashboard
        $this->getJson('/api/v1/dashboard/recent-sales')
            ->assertStatus(200)
            ->assertJsonFragment(['patientName' => 'Dashboard Customer']);

        $this->getJson('/api/v1/dashboard/alerts')
            ->assertStatus(200)
            ->assertJsonFragment(['batchNumber' => 'BN-DASH-LOW'])
            ->assertJsonFragment(['batchNumber' => 'BN-DASH-EXP']);

        $this->getJson('/api/v1/dashboard/recent-activities')
            ->assertStatus(200)
            ->assertJsonFragment(['reason' => 'Dashboard test inflow']);

        $this->getJson('/api/v1/dashboard')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'cards',
                    'charts' => ['sales14Days', 'purchases14Days', 'categoryStock'],
                    'tables' => ['recentSales', 'recentActivities'],
                    'alerts',
                ],
            ]);
    }

    public function test_dashboard_blade_view_requires_auth_and_renders_kpis_charts_and_alerts(): void
    {
        // Unauthenticated visitor should be redirected to login/home
        $this->get('/dashboard')->assertRedirect();

        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();

        $response = $this->actingAs($admin)->get('/dashboard');
        $response->assertStatus(200)
            ->assertSee('Pharmacy Operations Dashboard')
            ->assertSee('Revenue Curve (14 Days)')
            ->assertSee('Stock Purchases (14 Days)')
            ->assertSee('Stock by Category')
            ->assertSee('Low Stock Medicines Alert')
            ->assertSee('Recent Invoices')
            ->assertSee('dashboardManager(');
    }
}
