<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Employee;
use App\Models\Medicine;
use App\Models\Permission;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockHistory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReportsApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_reports_endpoints_enforce_authentication_and_reports_view_permission(): void
    {
        // Unauthenticated -> 401
        $this->getJson('/api/v1/reports/sales')->assertStatus(401);

        // Staff without reports.view -> 403
        $staff = Employee::query()->create([
            'employee_id' => 'EMP-RPT-NO',
            'name' => 'No Reports Staff',
            'username' => 'noreportsstaff',
            'email' => 'noreports@abm.test',
            'password' => Hash::make('secret123'),
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::query()->create([
            'employee_id' => $staff->id,
            'module' => 'reports',
            'can_view' => false,
            'can_add' => false,
            'can_edit' => false,
            'can_delete' => false,
        ]);

        $this->actingAs($staff, 'sanctum')
            ->getJson('/api/v1/reports/sales')
            ->assertStatus(403);
    }

    public function test_reports_endpoints_return_accurate_mysql_aggregations_and_date_ranges(): void
    {
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();

        $medA = Medicine::query()->create([
            'medicine_id' => 'MED-RPT-A',
            'name' => 'ReportMed Alpha',
            'generic_name' => 'Alpha Formula',
            'brand' => 'AlphaBrand',
            'category' => 'ReportTestCat',
            'type' => 'Tablet',
            'strength' => '500mg',
            'rack' => 'R1',
            'shelf' => 'S1',
            'is_active' => true,
        ]);

        $medB = Medicine::query()->create([
            'medicine_id' => 'MED-RPT-B',
            'name' => 'ReportMed Beta',
            'generic_name' => 'Beta Formula',
            'brand' => 'BetaBrand',
            'category' => 'ReportTestCat',
            'type' => 'Syrup',
            'strength' => '120ml',
            'rack' => 'R2',
            'shelf' => 'S2',
            'is_active' => true,
        ]);

        // Batches for exact valuation check:
        // Batch A: 20 units * 50 purchase = 1000, 20 * 80 selling = 1600 (In Stock)
        // Batch B: 5 units * 100 purchase = 500, 5 * 150 selling = 750 (Low Stock)
        $batchA = Batch::query()->create([
            'batch_id' => 'BAT-RPT-A',
            'medicine_id' => $medA->id,
            'batch_number' => 'BN-RPT-A',
            'quantity' => 20,
            'purchase_price' => 50,
            'selling_price' => 80,
            'manufacturing_date' => now()->subMonths(2)->toDateString(),
            'expiry_date' => now()->addMonths(8)->toDateString(),
            'status' => 'In Stock',
        ]);

        $batchB = Batch::query()->create([
            'batch_id' => 'BAT-RPT-B',
            'medicine_id' => $medB->id,
            'batch_number' => 'BN-RPT-B',
            'quantity' => 5,
            'purchase_price' => 100,
            'selling_price' => 150,
            'manufacturing_date' => now()->subMonths(2)->toDateString(),
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'status' => 'Low Stock',
        ]);

        // Today Cash Sale (subtotal 800, discount 50, final 750)
        $saleToday = Sale::query()->create([
            'invoice_number' => 'INV-RPT-TODAY-1',
            'patient_name' => 'Report Patient Today',
            'employee_id' => $admin->employee_id,
            'employee_name' => $admin->name,
            'employee_username' => $admin->username,
            'payment_method' => 'Cash',
            'subtotal' => 800,
            'total_discount' => 50,
            'final_amount' => 750,
            'amount_received' => 1000,
            'change_returned' => 250,
            'status' => 'Completed',
            'sale_date_time' => now(),
        ]);

        SaleItem::query()->create([
            'sale_id' => $saleToday->id,
            'medicine_id' => $medA->id,
            'medicine_code' => $medA->medicine_id,
            'medicine_name' => $medA->name,
            'generic_name' => $medA->generic_name,
            'strength' => $medA->strength,
            'batch_id' => $batchA->id,
            'batch_code' => $batchA->batch_id,
            'batch_number' => $batchA->batch_number,
            'quantity' => 10,
            'unit_price' => 80,
            'subtotal' => 800,
            'discount_amount' => 50,
            'total' => 750,
        ]);

        // Yesterday Card Sale (subtotal 300, discount 0, final 300)
        $saleYesterday = Sale::query()->create([
            'invoice_number' => 'INV-RPT-YEST-1',
            'patient_name' => 'Report Patient Yesterday',
            'employee_id' => $admin->employee_id,
            'employee_name' => $admin->name,
            'employee_username' => $admin->username,
            'payment_method' => 'Card',
            'subtotal' => 300,
            'total_discount' => 0,
            'final_amount' => 300,
            'amount_received' => 300,
            'change_returned' => 0,
            'status' => 'Completed',
            'sale_date_time' => now()->subDay(),
        ]);

        SaleItem::query()->create([
            'sale_id' => $saleYesterday->id,
            'medicine_id' => $medB->id,
            'medicine_code' => $medB->medicine_id,
            'medicine_name' => $medB->name,
            'generic_name' => $medB->generic_name,
            'strength' => $medB->strength,
            'batch_id' => $batchB->id,
            'batch_code' => $batchB->batch_id,
            'batch_number' => $batchB->batch_number,
            'quantity' => 2,
            'unit_price' => 150,
            'subtotal' => 300,
            'discount_amount' => 0,
            'total' => 300,
        ]);

        StockHistory::query()->create([
            'medicine_id' => $medA->medicine_id,
            'batch_id' => $batchA->batch_id,
            'action_type' => 'ADD',
            'previous_quantity' => 0,
            'changed_quantity' => 20,
            'new_quantity' => 20,
            'reason' => 'Report test stock entry',
            'employee_id' => $admin->employee_id,
            'employee_name' => $admin->name,
            'date_time' => now(),
        ]);

        $auth = $this->actingAs($admin, 'sanctum');

        // 1. Sales Report (today vs yesterday vs custom startDate..endDate)
        $todaySalesRes = $auth->getJson('/api/v1/reports/sales?dateRange=today');
        $todaySalesRes->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'summary' => ['totalInvoices', 'totalUnitsSold', 'totalSubtotal', 'totalDiscount', 'totalRevenue', 'cashRevenue', 'cardRevenue'],
                    'timeline',
                    'sales',
                ],
            ]);
        $this->assertGreaterThanOrEqual(750, $todaySalesRes->json('data.summary.cashRevenue'));

        $yestSalesRes = $auth->getJson('/api/v1/reports/sales?filterType=yesterday');
        $yestSalesRes->assertStatus(200);
        $this->assertGreaterThanOrEqual(300, $yestSalesRes->json('data.summary.cardRevenue'));

        $customSalesRes = $auth->getJson(sprintf(
            '/api/v1/reports/sales?startDate=%s&endDate=%s',
            now()->subDays(2)->toDateString(),
            now()->toDateString()
        ));
        $customSalesRes->assertStatus(200);
        $this->assertGreaterThanOrEqual(1050, $customSalesRes->json('data.summary.totalRevenue'));

        // 2. Revenue Report with monthlyBreakdown (YYYY-MM)
        $revRes = $auth->getJson('/api/v1/reports/revenue?dateRange=this_year');
        $revRes->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'summary' => ['grossRevenue', 'totalDiscounts', 'netRevenue', 'cashSales', 'cardSales', 'totalSalesCount'],
                    'monthlyBreakdown' => [['month', 'grossRevenue', 'discounts', 'netRevenue', 'count']],
                ],
            ]);
        $this->assertGreaterThanOrEqual(1050, $revRes->json('data.summary.netRevenue'));

        // 3. Best-Selling Medicines Report (ranked by unitsSold DESC + live currentStock)
        $bestRes = $auth->getJson('/api/v1/reports/best-selling-medicines?category=ReportTestCat&limit=5');
        $bestRes->assertStatus(200)
            ->assertJsonPath('data.count', 2)
            ->assertJsonPath('data.ranking.0.medicineName', 'ReportMed Alpha')
            ->assertJsonPath('data.ranking.0.unitsSold', 10)
            ->assertJsonPath('data.ranking.0.currentStock', 20)
            ->assertJsonPath('data.ranking.1.medicineName', 'ReportMed Beta')
            ->assertJsonPath('data.ranking.1.unitsSold', 2)
            ->assertJsonPath('data.ranking.1.currentStock', 5);

        // 4. Inventory Valuation Report filtered by category
        $invRes = $auth->getJson('/api/v1/reports/inventory?category=ReportTestCat');
        $invRes->assertStatus(200)
            ->assertJsonPath('data.summary.totalMedicines', 2)
            ->assertJsonPath('data.summary.totalBatches', 2)
            ->assertJsonPath('data.summary.totalStockUnits', 25)
            ->assertJsonPath('data.summary.totalPurchaseValuation', 1500)
            ->assertJsonPath('data.summary.totalSellingValuation', 2350)
            ->assertJsonPath('data.summary.potentialGrossProfit', 850)
            ->assertJsonPath('data.summary.inStockCount', 1)
            ->assertJsonPath('data.summary.lowStockCount', 1);

        // 5. Stock History Report
        $histRes = $auth->getJson('/api/v1/reports/stock-history?medicineId=MED-RPT-A');
        $histRes->assertStatus(200)
            ->assertJsonFragment(['reason' => 'Report test stock entry'])
            ->assertJsonStructure(['data' => ['pagination', 'actionBreakdown', 'records']]);

        // 6. Category Report
        $catRes = $auth->getJson('/api/v1/reports/category');
        $catRes->assertStatus(200)
            ->assertJsonFragment([
                'category' => 'ReportTestCat',
                'medicinesCount' => 2,
                'totalStockUnits' => 25,
                'unitsSold' => 12,
            ]);

        // 7. Generic Fallback /{reportType}
        $auth->getJson('/api/v1/reports/daily_sales')->assertStatus(200);
        $auth->getJson('/api/v1/reports/best_selling?category=ReportTestCat')->assertStatus(200);
        $auth->getJson('/api/v1/reports/total_inventory?category=ReportTestCat')->assertStatus(200);
        $auth->getJson('/api/v1/reports/category_stock')->assertStatus(200);
        $auth->getJson('/api/v1/reports/unknown_report_xyz')->assertStatus(404);
    }

    public function test_reports_blade_view_enforces_permission_and_renders_tabs_and_filters(): void
    {
        // Unauthenticated visitor should be redirected
        $this->get('/reports')->assertRedirect();

        // Employee without reports.view gets 403
        $staff = Employee::query()->create([
            'employee_id' => 'EMP-RPT-WEB-NO',
            'name' => 'No Web Reports Staff',
            'username' => 'nowebreports',
            'email' => 'nowebreports@abm.test',
            'password' => Hash::make('secret123'),
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::query()->create([
            'employee_id' => $staff->id,
            'module' => 'reports',
            'can_view' => false,
            'can_add' => false,
            'can_edit' => false,
            'can_delete' => false,
        ]);
        $this->actingAs($staff)->get('/reports')->assertStatus(403);

        // Admin sees the full Pharmacy Reports & Analytics workspace
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        $this->actingAs($admin)
            ->get('/reports')
            ->assertStatus(200)
            ->assertSee('Pharmacy Reports &amp; Analytics', false)
            ->assertSee('Print Active Report')
            ->assertSee('Gross Revenue')
            ->assertSee('Invoices Audited')
            ->assertSee('Units Dispensed')
            ->assertSee('Audit Registry')
            ->assertSee('Select Pharmacy Report')
            ->assertSee('1. Daily Sales Report')
            ->assertSee('reportsManager(');
    }
}
