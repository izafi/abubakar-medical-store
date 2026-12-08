<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Employee;
use App\Models\Medicine;
use App\Models\Permission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MedicineCounterModuleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_counter_endpoints_enforce_fefo_sellable_batches_and_exclude_expired_or_empty(): void
    {
        $med = Medicine::query()->create([
            'medicine_id' => 'MED-5501',
            'name' => 'Augmentin Duo',
            'generic_name' => 'Amoxicillin + Clavulanic Acid',
            'brand' => 'GSK',
            'formula' => 'Co-Amoxiclav 625',
            'strength' => '625mg',
            'type' => 'Tablet',
            'category' => 'Antibiotics',
            'usage' => 'Take 1 tablet every 12 hours after meals.',
            'manufacturer' => 'GlaxoSmithKline',
            'selling_price' => 400.00,
            'purchase_price' => 320.00,
            'rack' => 'Rack C-1',
            'shelf' => 'Shelf 2',
            'min_stock_alert' => 15,
            'is_active' => true,
        ]);

        // 1. Expired batch with positive quantity -> MUST NEVER appear as sellable
        Batch::query()->create([
            'medicine_id' => $med->id,
            'medicine_code' => $med->medicine_id,
            'batch_id' => 'BAT-5501-EXP',
            'batch_number' => 'BN-EXPIRED',
            'manufacturing_date' => now()->subMonths(24)->toDateString(),
            'expiry_date' => now()->subDay()->toDateString(),
            'purchase_price' => 300,
            'selling_price' => 380,
            'quantity' => 100,
            'rack' => 'Rack X-9',
            'shelf' => 'Quarantine',
        ]);

        // 2. Zero-quantity batch with future expiry -> MUST NEVER appear as sellable
        Batch::query()->create([
            'medicine_id' => $med->id,
            'medicine_code' => $med->medicine_id,
            'batch_id' => 'BAT-5501-OOS',
            'batch_number' => 'BN-EMPTY',
            'manufacturing_date' => now()->subMonths(2)->toDateString(),
            'expiry_date' => now()->addDays(60)->toDateString(),
            'purchase_price' => 310,
            'selling_price' => 390,
            'quantity' => 0,
            'rack' => 'Rack C-1',
            'shelf' => 'Shelf 2',
        ]);

        // 3. Later-expiring valid batch (inserted first to prove ordering is by expiry_date ASC, not insertion order)
        Batch::query()->create([
            'medicine_id' => $med->id,
            'medicine_code' => $med->medicine_id,
            'batch_id' => 'BAT-5501-LATE',
            'batch_number' => 'BN-FEFO-2',
            'manufacturing_date' => now()->subDays(10)->toDateString(),
            'expiry_date' => now()->addDays(180)->toDateString(),
            'purchase_price' => 330,
            'selling_price' => 425.00,
            'quantity' => 20,
            'rack' => 'Rack B-2',
            'shelf' => 'Shelf 4',
        ]);

        // 4. Earliest-expiring valid batch -> MUST be first (FEFO defaultBatch)
        Batch::query()->create([
            'medicine_id' => $med->id,
            'medicine_code' => $med->medicine_id,
            'batch_id' => 'BAT-5501-EARLY',
            'batch_number' => 'BN-FEFO-1',
            'manufacturing_date' => now()->subMonths(6)->toDateString(),
            'expiry_date' => now()->addDays(30)->toDateString(),
            'purchase_price' => 315,
            'selling_price' => 410.00,
            'quantity' => 10,
            'rack' => 'Rack A-1',
            'shelf' => 'Shelf 1',
        ]);

        // A. GET /api/v1/medicines/counter/catalog (eager loading + filters + pagination)
        DB::enableQueryLog();
        $catalogRes = $this->getJson('/api/v1/medicines/counter/catalog?q=Co-Amoxiclav&category=Antibiotics&type=Tablet&page=1&limit=10');
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Count query + medicines query + 1 eager-loaded batches query = 3 queries (no N+1)
        $this->assertLessThanOrEqual(4, $queryCount);

        $catalogRes->assertStatus(200)
            ->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.medicines.0.medicineId', 'MED-5501')
            ->assertJsonPath('data.medicines.0.availableQuantity', 30)
            ->assertJsonPath('data.medicines.0.batchesCount', 2)
            ->assertJsonPath('data.medicines.0.sellingPrice', 410)
            ->assertJsonPath('data.medicines.0.rack', 'Rack A-1')
            ->assertJsonPath('data.medicines.0.defaultBatch.batchNumber', 'BN-FEFO-1')
            ->assertJsonPath('data.medicines.0.availableBatches.0.batchNumber', 'BN-FEFO-1')
            ->assertJsonPath('data.medicines.0.availableBatches.1.batchNumber', 'BN-FEFO-2');

        // B. GET /api/v1/medicines/search (by generic, brand, formula, strength, category, code)
        foreach (['Augmentin', 'Clavulanic', 'GSK', '625mg', 'MED-5501'] as $term) {
            $searchRes = $this->getJson('/api/v1/medicines/search?q='.urlencode($term));
            $searchRes->assertStatus(200)
                ->assertJsonPath('data.0.medicineId', 'MED-5501')
                ->assertJsonPath('data.0.availableQuantity', 30)
                ->assertJsonCount(2, 'data.0.availableBatches');
        }

        // C. GET /api/v1/medicines/{id}/details (numeric ID and string MED-code)
        $detailsRes = $this->getJson("/api/v1/medicines/{$med->medicine_id}/details");
        $detailsRes->assertStatus(200)
            ->assertJsonPath('data.usage', 'Take 1 tablet every 12 hours after meals.')
            ->assertJsonPath('data.availableQuantity', 30)
            ->assertJsonPath('data.defaultBatch.batchId', 'BAT-5501-EARLY')
            ->assertJsonCount(2, 'data.availableBatches');

        $this->getJson("/api/v1/medicines/{$med->id}/details")
            ->assertStatus(200)
            ->assertJsonPath('data.medicineId', 'MED-5501');

        $this->getJson('/api/v1/medicines/MED-DOES-NOT-EXIST/details')->assertStatus(404);

        // D. GET /api/v1/medicines/{id}/available-batches (FEFO order, strictly excludes expired & zero-qty)
        $batchesRes = $this->getJson("/api/v1/medicines/{$med->medicine_id}/available-batches");
        $batchesRes->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.batchNumber', 'BN-FEFO-1')
            ->assertJsonPath('data.0.availableQuantity', 10)
            ->assertJsonPath('data.1.batchNumber', 'BN-FEFO-2')
            ->assertJsonPath('data.1.availableQuantity', 20)
            ->assertJsonMissing(['batchNumber' => 'BN-EXPIRED'])
            ->assertJsonMissing(['batchNumber' => 'BN-EMPTY']);
    }

    public function test_counter_blade_views_render_fefo_cards_role_routing_and_pos_cart_controls(): void
    {
        $med = Medicine::query()->create([
            'medicine_id' => 'MED-5601',
            'name' => 'Calpol Syrup',
            'generic_name' => 'Paracetamol',
            'strength' => '120mg/5ml',
            'type' => 'Syrup',
            'category' => 'Analgesics / Antipyretics',
            'usage' => 'Shake well before use.',
            'selling_price' => 110.00,
            'purchase_price' => 85.00,
            'rack' => 'Rack S-2',
            'shelf' => 'Shelf 3',
            'is_active' => true,
        ]);

        Batch::query()->create([
            'medicine_id' => $med->id,
            'medicine_code' => $med->medicine_id,
            'batch_id' => 'BAT-5601',
            'batch_number' => 'BN-CAL-01',
            'manufacturing_date' => now()->subMonth()->toDateString(),
            'expiry_date' => now()->addMonths(10)->toDateString(),
            'purchase_price' => 85,
            'selling_price' => 110,
            'quantity' => 35,
            'rack' => 'Rack S-2',
            'shelf' => 'Shelf 3',
        ]);

        // Unauthenticated /counter and / both redirect to /login
        $this->get('/counter')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/login');

        // Employee redirects from '/' to '/pos', and can access '/counter' directly
        $staff = Employee::query()->create([
            'employee_id' => 'EMP-850',
            'name' => 'Counter Clerk',
            'username' => 'counterclerk',
            'email' => 'counterclerk@example.com',
            'password' => 'pass1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::seedDefaultsForEmployee($staff, 'Employee');

        $this->actingAs($staff)->get('/')->assertRedirect(route('pos.index'));

        $staffCounter = $this->actingAs($staff)->get('/counter');
        $staffCounter->assertStatus(200)
            ->assertSee('medicineCounterManager')
            ->assertSee('Calpol Syrup')
            ->assertSee('BN-CAL-01')
            ->assertSee('Add to POS Cart')
            ->assertSee('FEFO Sellable Batch');

        // Admin lands on Medicine Counter at both '/' and '/counter'
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        $this->actingAs($admin)->get('/')
            ->assertStatus(200)
            ->assertSee('Medicine Counter')
            ->assertSee('Calpol Syrup');
    }
}
