<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Medicine;
use App\Models\Permission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MedicinesCatalogTest extends TestCase
{
    use DatabaseTransactions;

    public function test_medicine_types_and_categories_endpoints_return_merged_lists(): void
    {
        $typesRes = $this->getJson('/api/v1/medicines/types');
        $typesRes->assertStatus(200)
            ->assertJsonCount(11, 'data');

        $catsRes = $this->getJson('/api/v1/medicines/categories');
        $catsRes->assertStatus(200)
            ->assertJson(['success' => true]);

        $categories = $catsRes->json('data');
        $this->assertContains('Antibiotics', $categories);
        $this->assertSame('Other', end($categories));
    }

    public function test_medicine_crud_search_code_lookup_and_rbac_permissions(): void
    {
        $staff = Employee::query()->create([
            'employee_id' => 'EMP-810',
            'name' => 'Catalog Pharmacist',
            'username' => 'catalogpharma',
            'email' => 'catalogpharma@example.com',
            'password' => 'pass1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::seedDefaultsForEmployee($staff, 'Employee');

        // Standard Employee HAS medicines.add and medicines.edit by default
        Sanctum::actingAs($staff);

        // Missing required fields rejected with 400
        $this->postJson('/api/v1/medicines', ['name' => 'Incomplete'])->assertStatus(400);

        // Invalid dosage type rejected with 400
        $this->postJson('/api/v1/medicines', [
            'name' => 'Panadol',
            'genericName' => 'Paracetamol',
            'strength' => '500mg',
            'type' => 'InvalidType',
        ])->assertStatus(400);

        // Create valid medicine (auto-generates MED-100X)
        $createRes = $this->postJson('/api/v1/medicines', [
            'name' => 'Augmentin',
            'genericName' => 'Amoxicillin + Clavulanic Acid',
            'brand' => 'GSK',
            'formula' => 'Co-Amoxiclav',
            'strength' => '625mg',
            'type' => 'Tablet',
            'category' => 'Custom Beta-Lactam',
            'sellingPrice' => 420.50,
            'purchasePrice' => 350.00,
            'rack' => 'Rack B-2',
            'shelf' => 'Shelf 3',
            'minStockAlert' => 20,
        ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.name', 'Augmentin')
            ->assertJsonPath('data.availableStock', 0)
            ->assertJsonPath('data.batchesCount', 0);

        $medId = $createRes->json('data.id');
        $medCode = $createRes->json('data.medicineId');
        $this->assertStringStartsWith('MED-', $medCode);

        // Duplicate medicineId rejected with 409
        $this->postJson('/api/v1/medicines', [
            'medicineId' => $medCode,
            'name' => 'Duplicate Med',
            'genericName' => 'Paracetamol',
            'strength' => '500mg',
        ])->assertStatus(409);

        // Custom category now appears in /medicines/categories before 'Other'
        $catsAfter = $this->getJson('/api/v1/medicines/categories')->json('data');
        $this->assertContains('Custom Beta-Lactam', $catsAfter);
        $this->assertSame('Other', end($catsAfter));

        // Lookup by string medicineId (MED-100X) and numeric ID both succeed
        $this->getJson("/api/v1/medicines/{$medCode}")
            ->assertStatus(200)
            ->assertJsonPath('data.id', $medId);

        // Search by formula / genericName finds Augmentin
        $searchRes = $this->getJson('/api/v1/medicines?q=Clavulanic');
        $searchRes->assertStatus(200)
            ->assertJsonPath('count', 1)
            ->assertJsonPath('data.0.medicineId', $medCode);

        // Employee can edit medicine
        $updateRes = $this->putJson("/api/v1/medicines/{$medCode}", [
            'sellingPrice' => 450,
            'rack' => 'Rack C-1',
        ]);
        $updateRes->assertStatus(200)
            ->assertJsonPath('data.sellingPrice', 450)
            ->assertJsonPath('data.rack', 'Rack C-1');

        // Employee CANNOT delete medicine (Admin only -> 403)
        $this->deleteJson("/api/v1/medicines/{$medId}")->assertStatus(403);

        // Admin CAN delete medicine
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        Sanctum::actingAs($admin);
        $this->deleteJson("/api/v1/medicines/{$medCode}")
            ->assertStatus(200)
            ->assertJsonPath('data.deleted', true);

        $this->assertDatabaseMissing('medicines', ['id' => $medId]);
    }

    public function test_medicines_blade_view_enforces_auth_permissions_and_renders_partials(): void
    {
        // 1. Unauthenticated guest redirects to '/'
        $this->get('/medicines')->assertRedirect('/login');

        // 2. Seed a sample medicine so catalog data is passed to Blade
        Medicine::query()->create([
            'medicine_id' => 'MED-9901',
            'name' => 'Panadol Extend',
            'generic_name' => 'Paracetamol',
            'brand' => 'Haleon',
            'formula' => 'Acetaminophen',
            'strength' => '665mg',
            'type' => 'Tablet',
            'category' => 'Analgesics',
            'selling_price' => 65.00,
            'purchase_price' => 52.00,
            'rack' => 'Rack A-2',
            'shelf' => 'Shelf 4',
            'min_stock_alert' => 15,
            'is_active' => true,
        ]);

        // 3. Employee WITH medicines.view sees page & Add/Edit controls, WITHOUT Admin Delete button
        $staff = Employee::query()->create([
            'employee_id' => 'EMP-811',
            'name' => 'View Pharmacist',
            'username' => 'viewpharma',
            'email' => 'viewpharma@example.com',
            'password' => 'pass1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::seedDefaultsForEmployee($staff, 'Employee');

        $staffRes = $this->actingAs($staff)->get('/medicines');
        $staffRes->assertStatus(200)
            ->assertSee('Medicines Management')
            ->assertSee('medicinesManager')
            ->assertSee('Add New Medicine')
            ->assertSee('Panadol Extend')
            ->assertDontSee('title="Delete Medicine"', false);

        // 4. Employee WITHOUT medicines.view gets 403 Access Denied
        Permission::query()
            ->where('employee_id', $staff->id)
            ->where('module_name', 'medicines')
            ->update(['can_view' => false]);
        $staff->unsetRelation('permissions');

        $this->actingAs($staff)->get('/medicines')->assertStatus(403);

        // 5. Admin sees full catalog including Admin-only Delete button
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        $adminRes = $this->actingAs($admin)->get('/medicines');
        $adminRes->assertStatus(200)
            ->assertSee('Medicines Management')
            ->assertSee('Add New Medicine')
            ->assertSee('+ Custom Category...')
            ->assertSee('Active Batches')
            ->assertSee('title="Delete Medicine"', false);
    }
}
