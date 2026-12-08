<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Permission;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthEmployeePermissionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seeded_admin_can_login_by_username_and_email(): void
    {
        $resByUsername = $this->postJson('/api/v1/auth/login', [
            'username' => 'huzaifazafi',
            'password' => 'huzaifa2806',
        ]);

        $resByUsername->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user' => [
                        'employeeId' => 'EMP-001',
                        'name' => 'Huzaifa Zafi',
                        'username' => 'huzaifazafi',
                        'email' => 'huzaifazafi156@gmail.com',
                        'role' => 'Admin',
                        'status' => 'Active',
                    ],
                ],
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['token', 'user' => ['permissions']],
            ]);

        $resByEmail = $this->postJson('/api/v1/auth/login', [
            'username' => 'HUZAIFAZAFI156@GMAIL.COM',
            'password' => 'huzaifa2806',
        ]);

        $resByEmail->assertStatus(200)->assertJsonPath('data.user.username', 'huzaifazafi');
    }

    public function test_verify_password_strictly_checks_authenticated_employee(): void
    {
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        Sanctum::actingAs($admin);

        // Correct password succeeds
        $ok = $this->postJson('/api/v1/auth/verify-password', [
            'password' => 'huzaifa2806',
        ]);
        $ok->assertStatus(200)->assertJsonPath('data.verified', true);

        // Wrong password fails with 401 even if another employeeId is spoofed in body
        $bad = $this->postJson('/api/v1/auth/verify-password', [
            'employeeId' => 999,
            'password' => 'wrongpass',
        ]);
        $bad->assertStatus(401)->assertJson(['success' => false]);
    }

    public function test_admin_can_create_employee_and_rbac_enforces_module_permissions(): void
    {
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        Sanctum::actingAs($admin);

        // Invalid phone format rejected with 400
        $badPhone = $this->postJson('/api/v1/employees', [
            'name' => 'Bilal Pharmacist',
            'username' => 'bilalpharma',
            'email' => 'bilal@example.com',
            'phone' => '03001234567',
            'password' => 'staff1234',
            'role' => 'Employee',
        ]);
        $badPhone->assertStatus(400);

        // Valid employee creation seeds default standard permissions
        $created = $this->postJson('/api/v1/employees', [
            'name' => 'Bilal Pharmacist',
            'username' => 'bilalpharma',
            'email' => 'bilal@example.com',
            'phone' => '+923001234567',
            'password' => 'staff1234',
            'role' => 'Employee',
        ]);

        $created->assertStatus(201)
            ->assertJsonPath('data.role', 'Employee')
            ->assertJsonPath('data.permissions.sales.add', true)
            ->assertJsonPath('data.permissions.employees.view', false)
            ->assertJsonPath('data.permissions.medicines.delete', false);

        $staffId = $created->json('data.id');
        $staff = Employee::query()->findOrFail($staffId);

        // Standard employee lacks employees.view by default -> 403
        Sanctum::actingAs($staff);
        $this->getJson('/api/v1/employees')->assertStatus(403);
        $this->postJson('/api/v1/employees', [])->assertStatus(403);

        // Admin grants employees.view via PUT /api/v1/permissions/{id}
        Sanctum::actingAs($admin);
        $permUpdate = $this->putJson("/api/v1/permissions/{$staffId}", [
            'permissions' => [
                'employees' => ['view' => true, 'add' => false, 'edit' => false, 'delete' => false],
            ],
        ]);
        $permUpdate->assertStatus(200)
            ->assertJsonPath('data.permissions.employees.view', true);

        // Staff can now view employees list, but still cannot create employees (Admin only)
        Sanctum::actingAs($staff->fresh());
        $this->getJson('/api/v1/employees')->assertStatus(200);
        $this->postJson('/api/v1/employees', [])->assertStatus(403);
    }

    public function test_last_admin_and_self_deletion_guards_and_inactive_login_block(): void
    {
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        Sanctum::actingAs($admin);

        // Self-deletion blocked
        $this->deleteJson("/api/v1/employees/{$admin->id}")->assertStatus(400);

        // Deactivating last active Admin blocked
        $this->patchJson("/api/v1/employees/{$admin->id}/status")->assertStatus(400);

        // Create a staff member, toggle to Inactive, verify login blocked with 403
        $staff = Employee::query()->create([
            'employee_id' => 'EMP-777',
            'name' => 'Inactive Tester',
            'username' => 'inactivetester',
            'email' => 'inactive@example.com',
            'password' => 'pass1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::seedDefaultsForEmployee($staff, 'Employee');

        $toggle = $this->patchJson("/api/v1/employees/{$staff->id}/status");
        $toggle->assertStatus(200)->assertJsonPath('data.status', 'Inactive');

        $loginAttempt = $this->postJson('/api/v1/auth/login', [
            'username' => 'inactivetester',
            'password' => 'pass1234',
        ]);
        $loginAttempt->assertStatus(403);
    }

    public function test_employees_blade_view_enforces_guest_redirect_and_rbac(): void
    {
        // 1. Guest hitting /employees redirects to /login dedicated auth page
        $this->get('/employees')->assertRedirect('/login');
        $this->get('/login')->assertStatus(200)->assertSee('Station Access Authentication');

        // 2. Standard Employee without employees.view gets 403 Blade Access Restricted page
        $staff = Employee::query()->create([
            'employee_id' => 'EMP-778',
            'name' => 'Counter Only Staff',
            'username' => 'counteronly',
            'email' => 'counteronly@example.com',
            'password' => 'pass1234',
            'role' => 'Employee',
            'status' => 'Active',
        ]);
        Permission::seedDefaultsForEmployee($staff, 'Employee');

        $denied = $this->actingAs($staff)->get('/employees');
        $denied->assertStatus(403)->assertSee('Access Restricted');

        // 3. Admin renders full Staff & Permissions Blade view
        $admin = Employee::query()->where('username', 'huzaifazafi')->firstOrFail();
        $ok = $this->actingAs($admin)->get('/employees');
        $ok->assertStatus(200)
            ->assertSee('Staff &amp; Permissions', false)
            ->assertSee('Add Team Member')
            ->assertSee('Individual Module Permissions Matrix')
            ->assertSee('Huzaifa Zafi');
    }
}
