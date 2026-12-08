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

class BatchesInventoryModuleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_creating_medicine_with_initial_batch_atomically_creates_batch_and_stock_history(): void
    {
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        Sanctum::actingAs($admin);

        // Reject manufacturingDate > expiryDate with 400
        $this->postJson('/api/v1/medicines', [
            'name' => 'Bad Date Med',
            'genericName' => 'Ibuprofen',
            'strength' => '400mg',
            'batchNumber' => 'BN-BAD',
            'quantity' => 50,
            'manufacturingDate' => '2028-05-01',
            'expiryDate' => '2027-01-01',
        ])->assertStatus(400);

        $res = $this->postJson('/api/v1/medicines', [
            'name' => 'Flagyl',
            'genericName' => 'Metronidazole',
            'brand' => 'Sanofi',
            'formula' => 'Metronidazole BP',
            'strength' => '400mg',
            'type' => 'Tablet',
            'category' => 'Antibiotics',
            'purchasePrice' => 35.00,
            'sellingPrice' => 50.00,
            'rack' => 'Rack D-1',
            'shelf' => 'Shelf 2',
            'batchNumber' => 'BN-FLG-01',
            'quantity' => 120,
            'manufacturingDate' => now()->subMonths(1)->toDateString(),
            'expiryDate' => now()->addMonths(18)->toDateString(),
            'supplier' => 'Muller & Phipps',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.availableStock', 120)
            ->assertJsonPath('data.batchesCount', 1)
            ->assertJsonPath('data.batches.0.batchNumber', 'BN-FLG-01')
            ->assertJsonPath('data.batches.0.location', 'Rack D-1, Shelf 2')
            ->assertJsonPath('data.batches.0.status', 'In Stock');

        $medCode = $res->json('data.medicineId');
        $batchCode = $res->json('data.batches.0.batchId');

        $this->assertDatabaseHas('stock_histories', [
            'medicine_id' => $medCode,
            'batch_id' => $batchCode,
            'previous_quantity' => 0,
            'changed_quantity' => 120,
            'new_quantity' => 120,
            'action_type' => 'ADD',
        ]);
    }

    public function test_batches_crud_five_statuses_duplicate_increment_and_rbac(): void
    {
        $med = Medicine::query()->create([
            'medicine_id' => 'MED-4401',
            'name' => 'Amoxil',
            'generic_name' => 'Amoxicillin',
            'strength' => '500mg',
            'type' => 'Capsule',
            'category' => 'Antibiotics',
            'selling_price' => 180,
            'purchase_price' => 140,
            'rack' => 'Rack A-3',
            'shelf' => 'Shelf 2',
            'min_stock_alert' => 15,
            'is_active' => true,
        ]);

        $staff = Employee::query()->create([
            'employee_id' => 'EMP-840',
            'name' => 'Inventory Clerk',
            'username' => 'invclerk',
            'email' => 'invclerk@example.com',
            'password' => 'pass1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::seedDefaultsForEmployee($staff, 'Employee');

        // Default Employee has inventory.add = true, inventory.edit = false
        Sanctum::actingAs($staff);

        // 1. Create healthy In Stock batch
        $createRes = $this->postJson('/api/v1/batches', [
            'medicineId' => $med->medicine_id,
            'batchNumber' => 'BN-AMX-100',
            'manufacturingDate' => now()->subMonths(2)->toDateString(),
            'expiryDate' => now()->addDays(200)->toDateString(),
            'purchasePrice' => 140,
            'sellingPrice' => 180,
            'quantity' => 40,
            'rack' => 'Rack A-3',
            'shelf' => 'Shelf 5',
            'supplier' => 'GSK Distribution',
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.status', 'In Stock')
            ->assertJsonPath('data.location', 'Rack A-3, Shelf 5')
            ->assertJsonPath('data.canSell', true);

        $batchCode = $createRes->json('data.batchId');
        $batchNumericId = $createRes->json('data.id');

        // 2. Posting same (medicine_id, batch_number) increments quantity and logs ADD
        $incrementRes = $this->postJson('/api/v1/batches', [
            'medicineId' => $med->id,
            'batchNumber' => 'BN-AMX-100',
            'manufacturingDate' => now()->subMonths(2)->toDateString(),
            'expiryDate' => now()->addDays(200)->toDateString(),
            'quantity' => 25,
        ]);

        $incrementRes->assertStatus(200)
            ->assertJsonPath('data.quantity', 65)
            ->assertJsonPath('data.batchId', $batchCode);

        // 3. Create batches representing the remaining 4 statuses (Low Stock, Near Expiry, Out of Stock, Expired)
        $lowRes = $this->postJson('/api/v1/batches', [
            'medicineId' => $med->id,
            'batchNumber' => 'BN-LOW-01',
            'manufacturingDate' => now()->subMonths(3)->toDateString(),
            'expiryDate' => now()->addDays(180)->toDateString(),
            'quantity' => 8,
        ])->assertStatus(201)->assertJsonPath('data.status', 'Low Stock');

        $nearRes = $this->postJson('/api/v1/batches', [
            'medicineId' => $med->id,
            'batchNumber' => 'BN-NEAR-01',
            'manufacturingDate' => now()->subMonths(10)->toDateString(),
            'expiryDate' => now()->addDays(20)->toDateString(),
            'quantity' => 50,
        ])->assertStatus(201)->assertJsonPath('data.status', 'Near Expiry');

        $oosRes = $this->postJson('/api/v1/batches', [
            'medicineId' => $med->id,
            'batchNumber' => 'BN-OOS-01',
            'manufacturingDate' => now()->subMonths(4)->toDateString(),
            'expiryDate' => now()->addDays(150)->toDateString(),
            'quantity' => 0,
        ])->assertStatus(201)->assertJsonPath('data.status', 'Out of Stock')->assertJsonPath('data.canSell', false);

        $expRes = $this->postJson('/api/v1/batches', [
            'medicineId' => $med->id,
            'batchNumber' => 'BN-EXP-01',
            'manufacturingDate' => now()->subMonths(24)->toDateString(),
            'expiryDate' => now()->subDays(5)->toDateString(),
            'quantity' => 30,
        ])->assertStatus(201)->assertJsonPath('data.status', 'Expired')->assertJsonPath('data.canSell', false);

        // 4. Verify read sub-endpoints
        $this->getJson('/api/v1/batches/near-expiry')->assertStatus(200)
            ->assertJsonFragment(['batchNumber' => 'BN-NEAR-01']);

        $this->getJson('/api/v1/batches/expired')->assertStatus(200)
            ->assertJsonFragment(['batchNumber' => 'BN-EXP-01']);

        $this->getJson("/api/v1/batches/medicine/{$med->medicine_id}")
            ->assertStatus(200)
            ->assertJsonCount(5, 'data');

        $this->getJson("/api/v1/batches/{$batchCode}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $batchNumericId);

        // 5. Default Employee blocked from PUT /batches/{id} (missing inventory.edit) and DELETE (Admin only)
        $this->putJson("/api/v1/batches/{$batchCode}", ['quantity' => 70])->assertStatus(403);
        $this->deleteJson("/api/v1/batches/{$batchCode}")->assertStatus(403);

        // 6. Admin can update & delete batch
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        Sanctum::actingAs($admin);

        // Duplicate batchNumber check on update -> 409
        $this->putJson("/api/v1/batches/{$batchCode}", [
            'batchNumber' => 'BN-LOW-01',
        ])->assertStatus(409);

        $this->putJson("/api/v1/batches/{$batchCode}", [
            'quantity' => 80,
            'rack' => 'Rack Z-9',
            'shelf' => 'Shelf 9',
            'reason' => 'Cycle count adjustment',
        ])->assertStatus(200)
            ->assertJsonPath('data.quantity', 80)
            ->assertJsonPath('data.location', 'Rack Z-9, Shelf 9');

        $this->assertDatabaseHas('stock_histories', [
            'batch_id' => $batchCode,
            'previous_quantity' => 65,
            'changed_quantity' => 15,
            'new_quantity' => 80,
            'action_type' => 'UPDATE',
        ]);

        // Delete batch logs REMOVE when quantity > 0
        $expBatchId = $expRes->json('data.batchId');
        $this->deleteJson("/api/v1/batches/{$expBatchId}")
            ->assertStatus(200)
            ->assertJsonPath('data.deleted', true);

        $this->assertDatabaseHas('stock_histories', [
            'batch_id' => $expBatchId,
            'previous_quantity' => 30,
            'changed_quantity' => -30,
            'new_quantity' => 0,
            'action_type' => 'REMOVE',
        ]);
    }

    public function test_inventory_summary_atomic_stock_mutations_negative_guard_and_audit_history(): void
    {
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        Sanctum::actingAs($admin);

        $med = Medicine::query()->create([
            'medicine_id' => 'MED-4501',
            'name' => 'Brufen Syrup',
            'generic_name' => 'Ibuprofen',
            'strength' => '100mg/5ml',
            'type' => 'Syrup',
            'category' => 'NSAIDs',
            'selling_price' => 120,
            'purchase_price' => 90,
            'min_stock_alert' => 15,
            'is_active' => true,
        ]);

        $batch = Batch::query()->create([
            'medicine_id' => $med->id,
            'medicine_code' => $med->medicine_id,
            'batch_id' => 'BAT-4501',
            'batch_number' => 'BN-BRF-01',
            'manufacturing_date' => now()->subMonths(2)->toDateString(),
            'expiry_date' => now()->addDays(240)->toDateString(),
            'purchase_price' => 90,
            'selling_price' => 120,
            'quantity' => 20,
            'rack' => 'Rack S-1',
            'shelf' => 'Shelf 1',
        ]);

        // 1. Add stock (+15 -> 35)
        $this->postJson('/api/v1/inventory/add-stock', [
            'batchId' => $batch->batch_id,
            'quantity' => 15,
            'reason' => 'Distributor restock',
        ])->assertStatus(200)
            ->assertJsonPath('data.previousQuantity', 20)
            ->assertJsonPath('data.addedQuantity', 15)
            ->assertJsonPath('data.newQuantity', 35);

        // 2. Remove stock (-10 -> 25)
        $this->postJson('/api/v1/inventory/remove-stock', [
            'batchId' => $batch->id,
            'quantity' => 10,
            'reason' => 'Damaged bottle write-off',
        ])->assertStatus(200)
            ->assertJsonPath('data.previousQuantity', 35)
            ->assertJsonPath('data.removedQuantity', 10)
            ->assertJsonPath('data.newQuantity', 25);

        // 3. Strictly block negative stock on remove-stock (attempting -50 when 25 available -> 400)
        $this->postJson('/api/v1/inventory/remove-stock', [
            'batchId' => $batch->batch_id,
            'quantity' => 50,
            'reason' => 'Over-removal attempt',
        ])->assertStatus(400);

        $this->assertSame(25, $batch->fresh()->quantity);

        // 4. PUT /update-stock & POST /adjust-stock (set exact quantity & delta, block negative)
        $this->putJson('/api/v1/inventory/update-stock', [
            'batchId' => $batch->batch_id,
            'newQuantity' => -5,
        ])->assertStatus(400);

        $this->putJson('/api/v1/inventory/update-stock', [
            'batchId' => $batch->batch_id,
            'newQuantity' => 12,
            'reason' => 'Physical shelf audit',
        ])->assertStatus(200)
            ->assertJsonPath('data.newQuantity', 12)
            ->assertJsonPath('data.batch.status', 'Low Stock');

        $this->postJson('/api/v1/inventory/adjust-stock', [
            'batchId' => $batch->batch_id,
            'delta' => 8,
            'reason' => 'Found reserve pack',
        ])->assertStatus(200)
            ->assertJsonPath('data.newQuantity', 20)
            ->assertJsonPath('data.batch.status', 'In Stock');

        // 5. Summary / dashboard, listing, and history endpoints
        $this->getJson('/api/v1/inventory')->assertStatus(200)
            ->assertJsonFragment(['batchNumber' => 'BN-BRF-01']);

        $this->getJson('/api/v1/inventory/summary')->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'totalMedicines',
                    'totalBatches',
                    'totalStock',
                    'availableStock',
                    'lowStockCount',
                    'outOfStockCount',
                    'nearExpiryCount',
                    'expiredStockCount',
                    'totalCostValue',
                    'totalRetailValue',
                ],
            ]);

        $this->getJson('/api/v1/inventory/dashboard')->assertStatus(200);
        $this->getJson('/api/v1/inventory/low-stock')->assertStatus(200);
        $this->getJson('/api/v1/inventory/out-of-stock')->assertStatus(200);
        $this->getJson('/api/v1/inventory/near-expiry')->assertStatus(200);
        $this->getJson('/api/v1/inventory/expired')->assertStatus(200);
        $this->getJson('/api/v1/inventory/categories')->assertStatus(200);

        $histRes = $this->getJson('/api/v1/inventory/history?batchId=BAT-4501');
        $histRes->assertStatus(200)
            ->assertJsonPath('data.pagination.total', 4);

        $this->getJson('/api/v1/inventory/stock-history')->assertStatus(200);

        $batchHistRes = $this->getJson('/api/v1/inventory/history/BAT-4501');
        $batchHistRes->assertStatus(200)
            ->assertJsonCount(4, 'data');

        $this->assertSame(4, StockHistory::query()->where('batch_id', 'BAT-4501')->count());
    }

    public function test_inventory_blade_view_enforces_auth_permissions_and_renders_kpis_and_modals(): void
    {
        // 1. Unauthenticated guest redirects to '/'
        $this->get('/inventory')->assertRedirect('/login');

        $med = Medicine::query()->create([
            'medicine_id' => 'MED-4601',
            'name' => 'Cefspan Capsule',
            'generic_name' => 'Cefixime',
            'strength' => '400mg',
            'type' => 'Capsule',
            'category' => 'Antibiotics',
            'selling_price' => 390,
            'purchase_price' => 310,
            'min_stock_alert' => 15,
            'is_active' => true,
        ]);

        Batch::query()->create([
            'medicine_id' => $med->id,
            'medicine_code' => $med->medicine_id,
            'batch_id' => 'BAT-4601',
            'batch_number' => 'BN-CEF-2026',
            'manufacturing_date' => now()->subMonths(1)->toDateString(),
            'expiry_date' => now()->addDays(300)->toDateString(),
            'purchase_price' => 310,
            'selling_price' => 390,
            'quantity' => 45,
            'rack' => 'Rack B-1',
            'shelf' => 'Shelf 3',
            'supplier' => 'Barrett Hodgson',
        ]);

        // 2. Standard Employee (has inventory.view & inventory.add, does NOT have inventory.edit or Admin delete)
        $staff = Employee::query()->create([
            'employee_id' => 'EMP-842',
            'name' => 'Inventory Viewer',
            'username' => 'invviewer',
            'email' => 'invviewer@example.com',
            'password' => 'pass1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::seedDefaultsForEmployee($staff, 'Employee');

        $staffRes = $this->actingAs($staff)->get('/inventory?status=Low+Stock');
        $staffRes->assertStatus(200)
            ->assertSee('Inventory &amp; Batch Management', false)
            ->assertSee('inventoryManager')
            ->assertSee('Stock Movement History')
            ->assertSee('Add New Batch')
            ->assertSee('BN-CEF-2026')
            ->assertDontSee('title="Adjust Physical Stock"', false)
            ->assertDontSee('title="Delete Batch"', false);

        // 3. Revoking inventory.view returns 403
        Permission::query()
            ->where('employee_id', $staff->id)
            ->where('module_name', 'inventory')
            ->update(['can_view' => false]);
        $staff->unsetRelation('permissions');

        $this->actingAs($staff)->get('/inventory')->assertStatus(403);

        // 4. Admin sees full KPI strip, Adjust Stock, Edit Batch, Delete Batch, and all 3 modals
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        $adminRes = $this->actingAs($admin)->get('/inventory');
        $adminRes->assertStatus(200)
            ->assertSee('Total Stock')
            ->assertSee('Available Stock')
            ->assertSee('Register New Batch')
            ->assertSee('Stock Movement &amp; Audit History', false)
            ->assertSee('title="Adjust Physical Stock"', false)
            ->assertSee('title="Edit Batch"', false)
            ->assertSee('title="Delete Batch"', false);
    }
}
