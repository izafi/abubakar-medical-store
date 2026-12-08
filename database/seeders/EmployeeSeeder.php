<?php

namespace Database\Seeders;

use App\Constants\PharmacyConstants;
use App\Models\Employee;
use App\Models\Permission;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    /**
     * Seed default Administrator account and ensure all employees have permissions initialized.
     * Mirrors backEnd/config/seedData.js with requested credentials.
     */
    public function run(): void
    {
        if (Employee::query()->count() === 0) {
            $admin = Employee::query()->create([
                'employee_id' => 'EMP-001',
                'name' => 'Huzaifa Zafi',
                'username' => 'huzaifazafi',
                'email' => 'huzaifazafi156@gmail.com',
                'phone' => '',
                'password' => 'huzaifa2806',
                'role' => PharmacyConstants::USER_ROLES['ADMIN'],
                'status' => PharmacyConstants::EMPLOYEE_STATUS['ACTIVE'],
            ]);

            Permission::seedDefaultsForEmployee($admin, PharmacyConstants::USER_ROLES['ADMIN']);

            return;
        }

        // Ensure every existing employee has 5 module permission rows initialized
        $employees = Employee::query()->get();
        foreach ($employees as $emp) {
            if ($emp->permissions()->count() === 0) {
                Permission::seedDefaultsForEmployee($emp, $emp->role);
            }
        }
    }
}
