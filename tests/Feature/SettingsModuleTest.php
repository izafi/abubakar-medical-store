<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Permission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SettingsModuleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_get_settings_returns_seeded_store_profile_and_thresholds(): void
    {
        $response = $this->getJson('/api/v1/settings');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'storeName' => 'Abu Bakar Medical Store',
                    'branchName' => 'Main Branch',
                    'tagline' => 'PHARMACY INVENTORY SYSTEM',
                    'currency' => 'Rs',
                    'currencySymbol' => 'Rs.',
                    'licenseNumber' => 'PB-LHR-2026-99042',
                    'lowStockThreshold' => 15,
                    'expiryWarningDays' => 60,
                    'nearExpiryDays' => 60,
                ],
            ]);
    }

    public function test_only_admin_can_update_store_and_inventory_settings_with_alias_sync(): void
    {
        $staff = Employee::query()->create([
            'employee_id' => 'EMP-801',
            'name' => 'Counter Staff',
            'username' => 'staffsettings',
            'email' => 'staffsettings@example.com',
            'password' => 'pass1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::seedDefaultsForEmployee($staff, 'Employee');

        // Non-admin rejected with 403
        Sanctum::actingAs($staff);
        $this->patchJson('/api/v1/settings/store', ['storeName' => 'Unauthorized'])->assertStatus(403);
        $this->patchJson('/api/v1/settings/inventory', ['lowStockThreshold' => 25])->assertStatus(403);
        $this->postJson('/api/v1/settings/reset-demo-data')->assertStatus(403);

        // Admin updates store profile & verifies phone <-> contactNumber + currency -> currencySymbol sync
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        Sanctum::actingAs($admin);

        $storeRes = $this->patchJson('/api/v1/settings/store', [
            'storeName' => 'Abu Bakar Medical Store - Johar Town',
            'phone' => '+92 321 9876543',
            'currency' => 'PKR',
        ]);

        $storeRes->assertStatus(200)
            ->assertJsonPath('data.storeName', 'Abu Bakar Medical Store - Johar Town')
            ->assertJsonPath('data.phone', '+92 321 9876543')
            ->assertJsonPath('data.contactNumber', '+92 321 9876543')
            ->assertJsonPath('data.currency', 'PKR')
            ->assertJsonPath('data.currencySymbol', 'PKR.')
            ->assertJsonPath('data.updatedBy', 'Huzaifa Zafi');

        // Admin updates inventory thresholds & verifies nearExpiryDays <-> expiryWarningDays sync
        $invRes = $this->patchJson('/api/v1/settings/inventory', [
            'lowStockThreshold' => 20,
            'nearExpiryDays' => 45,
        ]);

        $invRes->assertStatus(200)
            ->assertJsonPath('data.lowStockThreshold', 20)
            ->assertJsonPath('data.nearExpiryDays', 45)
            ->assertJsonPath('data.expiryWarningDays', 45);

        // Invalid threshold (< 1) rejected with 400
        $this->patchJson('/api/v1/settings/inventory', ['lowStockThreshold' => 0])->assertStatus(400);

        // Reset demo data preserves employees, permissions, and customized settings
        $resetRes = $this->postJson('/api/v1/settings/reset-demo-data');
        $resetRes->assertStatus(200)
            ->assertJsonPath('data.settings.storeName', 'Abu Bakar Medical Store - Johar Town');

        $this->assertDatabaseHas('employees', ['username' => 'huzaifazafi']);
        $this->assertDatabaseHas('employees', ['username' => 'staffsettings']);
    }

    public function test_settings_blade_view_enforces_admin_only_and_renders_dynamic_branding(): void
    {
        // Guest redirected to '/'
        $this->get('/settings')->assertRedirect('/login');

        // Standard Employee denied with 403
        $staff = Employee::query()->create([
            'employee_id' => 'EMP-802',
            'name' => 'Counter Pharmacist',
            'username' => 'counterpharmacist',
            'email' => 'counterpharma@example.com',
            'password' => 'pass1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::seedDefaultsForEmployee($staff, 'Employee');

        $this->actingAs($staff)->get('/settings')
            ->assertStatus(403)
            ->assertSee('Access Restricted');

        // Admin renders full Settings Blade page & dynamic sidebar/header store settings
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        $res = $this->actingAs($admin)->get('/settings');

        $res->assertStatus(200)
            ->assertSee('System Settings')
            ->assertSee('Store Profile &amp; Branding', false)
            ->assertSee('Inventory Warning Thresholds')
            ->assertSee('Danger Zone: Reset Pharmacy Catalog &amp; Sales Data', false)
            ->assertSee('Rs.');
    }
}
