<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Employee;
use App\Models\Medicine;
use App\Models\Permission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SalesHistoryAndReturnTest extends TestCase
{
    use DatabaseTransactions;

    public function test_sales_history_filters_summary_immutability_guards_and_rbac(): void
    {
        $staff = Employee::query()->create([
            'employee_id' => 'EMP-870',
            'name' => 'Sales History Staff',
            'username' => 'saleshiststaff',
            'email' => 'saleshiststaff@example.com',
            'password' => 'pass1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::seedDefaultsForEmployee($staff, 'Employee');

        $med = Medicine::query()->create([
            'medicine_id' => 'MED-7701',
            'name' => 'Zyrtec 10mg',
            'generic_name' => 'Cetirizine',
            'strength' => '10mg',
            'type' => 'Tablet',
            'category' => 'Antihistamines',
            'selling_price' => 45.00,
            'purchase_price' => 30.00,
            'is_active' => true,
        ]);

        $batch = Batch::query()->create([
            'medicine_id' => $med->id,
            'medicine_code' => $med->medicine_id,
            'batch_id' => 'BAT-7701',
            'batch_number' => 'BN-ZYR-01',
            'manufacturing_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addMonths(12)->toDateString(),
            'purchase_price' => 30.00,
            'selling_price' => 45.00,
            'quantity' => 60,
        ]);

        Sanctum::actingAs($staff);

        $saleRes = $this->postJson('/api/v1/sales', [
            'patientName' => 'Zainab Tariq',
            'doctorName' => 'Dr. Nadia',
            'prescription' => '1 tab HS x 10 days',
            'prescriptionRef' => 'RX-7701',
            'paymentMethod' => 'Card',
            'items' => [
                ['batchId' => $batch->batch_id, 'quantity' => 10],
            ],
        ])->assertStatus(201);

        $saleId = $saleRes->json('data.id');
        $invNum = $saleRes->json('data.invoiceNumber');

        // 1. Search & filter endpoints (by patient, medicine_name, batch_number, paymentMethod, dateRange)
        $this->getJson('/api/v1/sales?search=Zyrtec&paymentMethod=Card&dateRange=today')
            ->assertStatus(200)
            ->assertJsonFragment(['invoiceNumber' => $invNum]);

        $this->getJson('/api/v1/sales/history?search=BN-ZYR-01&dateRange=this_month')
            ->assertStatus(200)
            ->assertJsonFragment(['invoiceNumber' => $invNum]);

        $this->getJson('/api/v1/sales/history/search?q=RX-7701')
            ->assertStatus(200)
            ->assertJsonPath('data.count', 1);

        $this->getJson('/api/v1/sales/today')
            ->assertStatus(200)
            ->assertJsonFragment(['invoiceNumber' => $invNum]);

        $this->getJson('/api/v1/sales/history/today')
            ->assertStatus(200)
            ->assertJsonFragment(['invoiceNumber' => $invNum]);

        $this->getJson('/api/v1/sales/summary')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'totalSalesCount',
                    'todaySalesCount',
                    'totalRevenue',
                    'todayRevenue',
                    'totalDiscountGiven',
                    'averageOrderValue',
                    'paymentMethods' => ['cash', 'card'],
                ],
            ]);

        $this->getJson("/api/v1/sales/{$invNum}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $saleId);

        $this->getJson("/api/v1/sales/history/{$saleId}")
            ->assertStatus(200)
            ->assertJsonPath('data.sale.invoiceNumber', $invNum);

        // 2. Compliance Immutability Guards -> strictly 403
        $this->putJson("/api/v1/sales/{$saleId}", ['finalAmount' => 1])->assertStatus(403);
        $this->patchJson("/api/v1/sales/{$saleId}", ['status' => 'Cancelled'])->assertStatus(403);
        $this->deleteJson("/api/v1/sales/{$saleId}")->assertStatus(403);

        // 3. Revoking sales.view blocks read endpoints with 403
        Permission::query()
            ->where('employee_id', $staff->id)
            ->where('module_name', 'sales')
            ->update(['can_view' => false]);
        $staff->unsetRelation('permissions');

        $this->getJson('/api/v1/sales/history')->assertStatus(403);
    }

    public function test_return_sale_item_supports_partial_and_full_returns_atomically(): void
    {
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        Sanctum::actingAs($admin);

        $medA = Medicine::query()->create([
            'medicine_id' => 'MED-7801',
            'name' => 'Amoxil 500',
            'generic_name' => 'Amoxicillin',
            'strength' => '500mg',
            'type' => 'Capsule',
            'category' => 'Antibiotics',
            'selling_price' => 100.00,
            'purchase_price' => 75.00,
            'is_active' => true,
        ]);

        $medB = Medicine::query()->create([
            'medicine_id' => 'MED-7802',
            'name' => 'Brufen 400',
            'generic_name' => 'Ibuprofen',
            'strength' => '400mg',
            'type' => 'Tablet',
            'category' => 'NSAIDs',
            'selling_price' => 50.00,
            'purchase_price' => 35.00,
            'is_active' => true,
        ]);

        $batchA = Batch::query()->create([
            'medicine_id' => $medA->id,
            'medicine_code' => $medA->medicine_id,
            'batch_id' => 'BAT-7801',
            'batch_number' => 'BN-AMX-78',
            'manufacturing_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addMonths(12)->toDateString(),
            'purchase_price' => 75.00,
            'selling_price' => 100.00,
            'quantity' => 50,
        ]);

        $batchB = Batch::query()->create([
            'medicine_id' => $medB->id,
            'medicine_code' => $medB->medicine_id,
            'batch_id' => 'BAT-7802',
            'batch_number' => 'BN-BRF-78',
            'manufacturing_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addMonths(12)->toDateString(),
            'purchase_price' => 35.00,
            'selling_price' => 50.00,
            'quantity' => 40,
        ]);

        // Create a 2-item sale: 5x medA (500) + 4x medB (200) = 700
        $saleRes = $this->postJson('/api/v1/sales', [
            'patientName' => 'Hassan Ali',
            'paymentMethod' => 'Cash',
            'items' => [
                ['batchId' => $batchA->batch_id, 'quantity' => 5],
                ['batchId' => $batchB->batch_id, 'quantity' => 4],
            ],
        ])->assertStatus(201);

        $saleId = $saleRes->json('data.id');
        $invNum = $saleRes->json('data.invoiceNumber');

        $this->assertSame(45, $batchA->fresh()->quantity);
        $this->assertSame(36, $batchB->fresh()->quantity);

        // 1. Mismatched medicine on invoice -> 400
        $this->postJson('/api/v1/sales/return-item', [
            'invoiceNumber' => $invNum,
            'medicineName' => 'NonExistent Drug',
            'quantity' => 1,
        ])->assertStatus(400);

        // 2. Partial return on medA (return 2 of 5 -> 3 left on sale, batchA goes 45 -> 47)
        $partialRes = $this->postJson('/api/v1/sales/return-item', [
            'invoiceNumber' => $invNum,
            'batchNumber' => 'BN-AMX-78',
            'quantity' => 2,
            'reason' => 'Customer only needed 3 capsules',
        ]);

        $partialRes->assertStatus(200)
            ->assertJsonPath('data.returnedQuantity', 2)
            ->assertJsonPath('data.isEntireSaleRemoved', false)
            ->assertJsonPath('data.updatedSale.finalAmount', 500)
            ->assertJsonPath('data.updatedBatch.quantity', 47);

        $this->assertSame(47, $batchA->fresh()->quantity);
        $this->assertDatabaseHas('stock_histories', [
            'batch_id' => $batchA->batch_id,
            'previous_quantity' => 45,
            'changed_quantity' => 2,
            'new_quantity' => 47,
            'action_type' => 'RETURN',
        ]);

        // 3. Full return of remaining 3 units of medA -> medB still remains (200)
        $this->postJson('/api/v1/sales/return-item', [
            'invoiceNumber' => $invNum,
            'batchNumber' => 'BN-AMX-78',
            'quantity' => 3,
        ])->assertStatus(200)
            ->assertJsonPath('data.isEntireSaleRemoved', false)
            ->assertJsonPath('data.updatedSale.finalAmount', 200);

        $this->assertSame(50, $batchA->fresh()->quantity);

        // 4. Full return of remaining 4 units of medB -> entire Sale & Invoice removed
        $finalRes = $this->postJson('/api/v1/sales/return-item', [
            'invoiceNumber' => $invNum,
            'batchNumber' => 'BN-BRF-78',
            'quantity' => 4,
        ]);

        $finalRes->assertStatus(200)
            ->assertJsonPath('data.returnedQuantity', 4)
            ->assertJsonPath('data.isEntireSaleRemoved', true)
            ->assertJsonPath('data.updatedSale', null);

        $this->assertSame(40, $batchB->fresh()->quantity);
        $this->assertDatabaseMissing('sales', ['id' => $saleId]);
        $this->assertDatabaseMissing('invoices', ['sale_id' => $saleId]);
    }

    public function test_sales_history_blade_view_enforces_permissions_and_renders_kpis_invoice_and_return_modals(): void
    {
        // Unauthenticated /sales redirects to '/'
        $this->get('/sales')->assertRedirect('/login');

        $staff = Employee::query()->create([
            'employee_id' => 'EMP-875',
            'name' => 'Sales Viewer',
            'username' => 'salesviewer',
            'email' => 'salesviewer@example.com',
            'password' => 'pass1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::seedDefaultsForEmployee($staff, 'Employee');

        $res = $this->actingAs($staff)->get('/sales');
        $res->assertStatus(200)
            ->assertSee('Sales History &amp; Audit Logs', false)
            ->assertSee('salesHistoryManager')
            ->assertSee('Avg. Order Value')
            ->assertSee('Payment Methods')
            ->assertSee('Process Customer Item Return')
            ->assertSee('CASH MEMO / TAX INVOICE');

        // Revoking sales.view blocks /sales with 403
        Permission::query()
            ->where('employee_id', $staff->id)
            ->where('module_name', 'sales')
            ->update(['can_view' => false]);
        $staff->unsetRelation('permissions');

        $this->actingAs($staff)->get('/sales')->assertStatus(403);
    }
}
