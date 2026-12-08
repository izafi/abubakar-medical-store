<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Employee;
use App\Models\Medicine;
use App\Models\Permission;
use App\Models\StockHistory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SalesPosInvoicesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_checkout_enforces_password_safety_rules_server_calculations_and_atomic_rollback(): void
    {
        $cashier = Employee::query()->create([
            'employee_id' => 'EMP-860',
            'name' => 'POS Cashier',
            'username' => 'poscashier',
            'email' => 'poscashier@example.com',
            'password' => 'secret1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::seedDefaultsForEmployee($cashier, 'Employee');

        $med = Medicine::query()->create([
            'medicine_id' => 'MED-6601',
            'name' => 'Panadol Extra',
            'generic_name' => 'Paracetamol + Caffeine',
            'strength' => '500mg',
            'type' => 'Tablet',
            'category' => 'Analgesics',
            'selling_price' => 100.00,
            'purchase_price' => 75.00,
            'min_stock_alert' => 15,
            'is_active' => true,
        ]);

        $validBatch = Batch::query()->create([
            'medicine_id' => $med->id,
            'medicine_code' => $med->medicine_id,
            'batch_id' => 'BAT-6601-OK',
            'batch_number' => 'BN-PAN-OK',
            'manufacturing_date' => now()->subMonths(2)->toDateString(),
            'expiry_date' => now()->addMonths(12)->toDateString(),
            'purchase_price' => 75.00,
            'selling_price' => 100.00,
            'quantity' => 25,
            'rack' => 'Rack A-1',
            'shelf' => 'Shelf 1',
        ]);

        $expiredBatch = Batch::query()->create([
            'medicine_id' => $med->id,
            'medicine_code' => $med->medicine_id,
            'batch_id' => 'BAT-6601-EXP',
            'batch_number' => 'BN-PAN-EXP',
            'manufacturing_date' => now()->subMonths(24)->toDateString(),
            'expiry_date' => now()->subDays(2)->toDateString(),
            'purchase_price' => 70.00,
            'selling_price' => 95.00,
            'quantity' => 30,
            'rack' => 'Rack X-1',
            'shelf' => 'Shelf 9',
        ]);

        Sanctum::actingAs($cashier);

        // 1. Missing employeePassword -> 401
        $this->postJson('/api/v1/sales/checkout', [
            'items' => [['batchId' => $validBatch->batch_id, 'quantity' => 2]],
        ])->assertStatus(401);

        // 2. Wrong employeePassword -> 401 and stock untouched
        $this->postJson('/api/v1/sales/checkout', [
            'employeePassword' => 'wrongpass',
            'items' => [['batchId' => $validBatch->batch_id, 'quantity' => 2]],
        ])->assertStatus(401);
        $this->assertSame(25, $validBatch->fresh()->quantity);

        // 3. Expired batch -> 400 SAFETY VIOLATION and stock untouched (even if item 1 was valid)
        $this->postJson('/api/v1/sales/checkout', [
            'employeePassword' => 'secret1234',
            'items' => [
                ['batchId' => $validBatch->batch_id, 'quantity' => 2],
                ['batchId' => $expiredBatch->batch_id, 'quantity' => 1],
            ],
        ])->assertStatus(400)
            ->assertJsonFragment(['success' => false]);
        $this->assertSame(25, $validBatch->fresh()->quantity);

        // 4. Insufficient stock -> 400 and stock untouched
        $this->postJson('/api/v1/sales/checkout', [
            'employeePassword' => 'secret1234',
            'items' => [['batchId' => $validBatch->batch_id, 'quantity' => 50]],
        ])->assertStatus(400);
        $this->assertSame(25, $validBatch->fresh()->quantity);

        // 5. Successful 3-step checkout with tampered client unitPrice (must use server batch selling_price=100)
        //    12 units * 100 = 1200 subtotal; 10% item discount = 120; orderDiscount = 30; totalDiscount = 150; finalAmount = 1050;
        //    amountReceived = 1500 => changeReturned = 450; remaining batch quantity = 25 - 12 = 13 (Low Stock)
        $checkoutRes = $this->postJson('/api/v1/sales/checkout', [
            'employeePassword' => 'secret1234',
            'patientInfo' => [
                'patientName' => 'Ali Raza',
                'doctorName' => 'Dr. Kamran',
                'prescription' => '1 tab BD x 6 days',
                'prescriptionRef' => 'RX-2026-88',
            ],
            'paymentMethod' => 'Cash',
            'orderDiscount' => 30,
            'amountReceived' => 1500,
            'items' => [
                [
                    'batchId' => $validBatch->batch_id,
                    'quantity' => 12,
                    'unitPrice' => 1.00, // tampered client price must be ignored
                    'discountPercent' => 10,
                ],
            ],
        ]);

        $checkoutRes->assertStatus(201)
            ->assertJsonPath('data.sale.patientName', 'Ali Raza')
            ->assertJsonPath('data.sale.doctorName', 'Dr. Kamran')
            ->assertJsonPath('data.sale.subtotal', 1200)
            ->assertJsonPath('data.sale.totalDiscount', 150)
            ->assertJsonPath('data.sale.finalAmount', 1050)
            ->assertJsonPath('data.sale.amountReceived', 1500)
            ->assertJsonPath('data.sale.changeReturned', 450)
            ->assertJsonPath('data.sale.items.0.unitPrice', 100)
            ->assertJsonPath('data.invoice.grandTotal', 1050);

        $saleId = $checkoutRes->json('data.sale.id');
        $invoiceNumber = $checkoutRes->json('data.sale.invoiceNumber');

        // Verify batch deducted to 13 and status recomputed to Low Stock
        $freshBatch = $validBatch->fresh();
        $this->assertSame(13, $freshBatch->quantity);
        $this->assertSame('Low Stock', $freshBatch->status);

        // Verify StockHistory ('SALE') row recorded
        $this->assertDatabaseHas('stock_histories', [
            'medicine_id' => $med->medicine_id,
            'batch_id' => $validBatch->batch_id,
            'previous_quantity' => 25,
            'changed_quantity' => -12,
            'new_quantity' => 13,
            'action_type' => 'SALE',
        ]);

        // Verify Invoice retrieval endpoints
        $this->getJson('/api/v1/invoices/recent')->assertStatus(200)
            ->assertJsonFragment(['invoiceNumber' => $invoiceNumber]);

        $this->getJson("/api/v1/invoices/number/{$invoiceNumber}")->assertStatus(200)
            ->assertJsonPath('data.grandTotal', 1050)
            ->assertJsonPath('data.items.0.batchNumber', 'BN-PAN-OK');

        $this->getJson("/api/v1/invoices/sale/{$saleId}")->assertStatus(200)
            ->assertJsonPath('data.invoiceNumber', $invoiceNumber);

        $this->getJson('/api/v1/invoices?search=Ali')->assertStatus(200)
            ->assertJsonFragment(['invoiceNumber' => $invoiceNumber]);

        $this->getJson("/api/v1/invoices/{$invoiceNumber}")->assertStatus(200)
            ->assertJsonPath('data.saleId', $saleId);
    }

    public function test_idempotency_key_prevents_duplicate_sales_and_double_deduction(): void
    {
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        Sanctum::actingAs($admin);

        $med = Medicine::query()->create([
            'medicine_id' => 'MED-6701',
            'name' => 'Disprin',
            'generic_name' => 'Aspirin',
            'strength' => '300mg',
            'type' => 'Tablet',
            'category' => 'Analgesics',
            'selling_price' => 25.00,
            'purchase_price' => 18.00,
            'is_active' => true,
        ]);

        $batch = Batch::query()->create([
            'medicine_id' => $med->id,
            'medicine_code' => $med->medicine_id,
            'batch_id' => 'BAT-6701',
            'batch_number' => 'BN-DSP-01',
            'manufacturing_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addMonths(10)->toDateString(),
            'purchase_price' => 18,
            'selling_price' => 25,
            'quantity' => 40,
        ]);

        $payload = [
            'idempotencyKey' => 'POS-IDEMP-TEST-9988',
            'paymentMethod' => 'Card',
            'items' => [
                ['batchId' => $batch->batch_id, 'quantity' => 5],
            ],
        ];

        $first = $this->postJson('/api/v1/sales', $payload);
        $first->assertStatus(201)
            ->assertJsonPath('data.finalAmount', 125)
            ->assertJsonPath('data.paymentMethod', 'Card');

        $second = $this->postJson('/api/v1/sales', $payload);
        $second->assertStatus(201)
            ->assertJsonPath('data.invoiceNumber', $first->json('data.invoiceNumber'));

        // Stock deducted only once (40 - 5 = 35) and only 1 StockHistory SALE row
        $this->assertSame(35, $batch->fresh()->quantity);
        $this->assertSame(
            1,
            StockHistory::query()->where('batch_id', $batch->batch_id)->where('action_type', 'SALE')->count()
        );
    }

    public function test_pos_blade_view_enforces_permissions_and_renders_cart_checkout_and_invoice_modal(): void
    {
        // Unauthenticated /pos redirects to '/'
        $this->get('/pos')->assertRedirect('/login');

        $med = Medicine::query()->create([
            'medicine_id' => 'MED-6801',
            'name' => 'Rigix 10mg',
            'generic_name' => 'Cetirizine',
            'strength' => '10mg',
            'type' => 'Tablet',
            'category' => 'Antihistamines',
            'selling_price' => 55.00,
            'purchase_price' => 40.00,
            'rack' => 'Rack A-2',
            'shelf' => 'Shelf 3',
            'is_active' => true,
        ]);

        Batch::query()->create([
            'medicine_id' => $med->id,
            'medicine_code' => $med->medicine_id,
            'batch_id' => 'BAT-6801',
            'batch_number' => 'BN-RGX-01',
            'manufacturing_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addMonths(12)->toDateString(),
            'purchase_price' => 40,
            'selling_price' => 55,
            'quantity' => 50,
            'rack' => 'Rack A-2',
            'shelf' => 'Shelf 3',
        ]);

        $staff = Employee::query()->create([
            'employee_id' => 'EMP-865',
            'name' => 'POS Operator',
            'username' => 'posoperator',
            'email' => 'posoperator@example.com',
            'password' => 'pass1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::seedDefaultsForEmployee($staff, 'Employee');

        $res = $this->actingAs($staff)->get('/pos');
        $res->assertStatus(200)
            ->assertSee('Sales &amp; POS Billing', false)
            ->assertSee('posManager')
            ->assertSee('Rigix 10mg')
            ->assertSee('BN-RGX-01')
            ->assertSee('Add product (Enter / F4)')
            ->assertSee('Save sale (F2)')
            ->assertSee('CASH MEMO / TAX INVOICE');

        // Revoking sales.view blocks /pos with 403
        Permission::query()
            ->where('employee_id', $staff->id)
            ->where('module_name', 'sales')
            ->update(['can_view' => false]);
        $staff->unsetRelation('permissions');

        $this->actingAs($staff)->get('/pos')->assertStatus(403);
    }
}
