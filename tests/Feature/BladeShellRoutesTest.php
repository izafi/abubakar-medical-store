<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BladeShellRoutesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_named_pharmacy_blade_routes_render_cleanly(): void
    {
        $admin = Employee::query()->where('role', 'Admin')->first() ?? Employee::query()->create([
            'employee_id' => 'EMP-900',
            'name' => 'Admin Tester',
            'username' => 'admintester',
            'email' => 'admintester@example.com',
            'password' => 'huzaifa2806',
            'role' => 'Admin',
            'status' => 'Active',
        ]);

        $routes = [
            route('home', [], false),
            route('counter', [], false),
            route('medicines.index', [], false),
            route('inventory.index', [], false),
            route('pos.index', [], false),
            route('sales.index', [], false),
            route('dashboard', [], false),
            route('employees.index', [], false),
            route('reports.index', [], false),
            route('settings.index', [], false),
        ];

        foreach ($routes as $uri) {
            $response = $this->actingAs($admin)->get($uri);
            $response->assertStatus(200);
            $response->assertSee('Abu Bakar Medical Store');
            $response->assertSee('Pharmacy Navigation');
        }
    }

    public function test_employee_role_redirects_from_root_to_pos(): void
    {
        $employee = Employee::query()->create([
            'employee_id' => 'EMP-901',
            'name' => 'Counter Staff',
            'username' => 'counterstafftest',
            'email' => 'counterstafftest@example.com',
            'password' => 'pass1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);

        $response = $this->actingAs($employee)->get('/');

        $response->assertRedirect(route('pos.index'));
    }

    public function test_admin_role_lands_on_medicine_counter_at_root(): void
    {
        $admin = Employee::query()->where('role', 'Admin')->firstOrFail();

        $response = $this->actingAs($admin)->get('/');

        $response->assertStatus(200);
        $response->assertSee('Medicine Counter');
    }
}
