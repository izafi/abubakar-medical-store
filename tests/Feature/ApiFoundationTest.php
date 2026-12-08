<?php

namespace Tests\Feature;

use App\Constants\PharmacyConstants;
use Tests\TestCase;

class ApiFoundationTest extends TestCase
{
    public function test_database_connection_is_strictly_mysql(): void
    {
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('mysql', \Illuminate\Support\Facades\DB::connection()->getDriverName());
        $this->assertNull(config('database.connections.sqlite'));
        $this->assertFileDoesNotExist(database_path('database.sqlite'));
    }

    public function test_api_v1_index_returns_operational_endpoints(): void
    {
        $response = $this->getJson('/api/v1');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Abu Bakar Medical Store API v1 Operational',
                'version' => '1.0.0',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'version',
                'endpoints' => [
                    'health',
                    'auth',
                    'employees',
                    'permissions',
                    'medicines',
                    'batches',
                    'inventory',
                    'sales',
                    'invoices',
                    'dashboard',
                    'reports',
                    'settings',
                ],
            ]);
    }

    public function test_api_v1_health_verifies_live_mysql_connection(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'All system components operational.',
                'data' => [
                    'service' => 'Abu Bakar Medical Store API',
                    'database' => [
                        'driver' => 'mysql',
                        'status' => 'connected',
                        'connected' => true,
                        'name' => 'abubakar_medical_store',
                    ],
                ],
            ]);
    }

    public function test_unknown_api_route_returns_standardized_404_json(): void
    {
        $response = $this->getJson('/api/v1/unknown-endpoint');

        $response->assertStatus(404)
            ->assertJsonStructure([
                'success',
                'message',
                'errors',
            ])
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_pharmacy_constants_match_reference_specification(): void
    {
        $this->assertCount(11, PharmacyConstants::MEDICINE_TYPES);
        $this->assertCount(21, PharmacyConstants::DEFAULT_THERAPEUTIC_CATEGORIES);
        $this->assertCount(5, PharmacyConstants::BATCH_STATUS_LIST);
        $this->assertCount(5, PharmacyConstants::PERMISSION_MODULE_LIST);
        $this->assertCount(4, PharmacyConstants::PERMISSION_ACTION_LIST);
    }
}
