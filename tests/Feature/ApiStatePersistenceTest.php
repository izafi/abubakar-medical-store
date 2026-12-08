<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

class ApiStatePersistenceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_pos_cart_is_persisted_and_cleared_via_mysql_api(): void
    {
        $this->getJson('/api/v1/pos/cart')->assertStatus(401);

        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        $auth = $this->actingAs($admin, 'sanctum');

        $sampleItems = [
            [
                'medicineId' => 'MED-001',
                'medicineName' => 'Panadol 500mg',
                'batchId' => 'BAT-001',
                'batchNumber' => 'BN-100',
                'unitPrice' => 50,
                'quantity' => 2,
                'discount' => 0,
            ],
        ];

        $auth->putJson('/api/v1/pos/cart', ['items' => $sampleItems])
            ->assertStatus(200)
            ->assertJsonPath('data.items.0.medicineId', 'MED-001')
            ->assertJsonPath('data.items.0.quantity', 2);

        $auth->getJson('/api/v1/pos/cart')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.batchNumber', 'BN-100');

        $auth->deleteJson('/api/v1/pos/cart')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data.items');

        $auth->getJson('/api/v1/pos/cart')
            ->assertStatus(200)
            ->assertJsonCount(0, 'data.items');
    }

    public function test_sidebar_preference_is_persisted_in_mysql_and_rendered_in_layout(): void
    {
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/v1/auth/preferences', ['sidebarCollapsed' => true])
            ->assertStatus(200)
            ->assertJsonPath('data.sidebarCollapsed', true);

        $admin->refresh();
        $this->assertTrue((bool) $admin->sidebar_collapsed);

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('sidebarCollapsed: true', false)
            ->assertSee('z-30 w-[76px]', false)
            ->assertDontSee('z-30 w-[264px]', false);
    }

    public function test_frontend_resources_contain_zero_local_or_session_storage_calls(): void
    {
        $resourcesPath = resource_path();
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resourcesPath));

        $violations = [];
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $contents = file_get_contents($file->getPathname()) ?: '';
            if (preg_match('/\b(localStorage|sessionStorage)\b/', $contents)) {
                $violations[] = $file->getPathname();
            }
        }

        $this->assertSame([], $violations, 'Found forbidden browser storage usage in: '.implode(', ', $violations));
    }
}
