<?php

namespace App\Http\Controllers\Api\V1;

use App\Constants\PharmacyConstants;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Permission;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    /**
     * Resolve an employee by primary key ID or string employee_id (e.g. EMP-001).
     */
    protected function findEmployee(string|int $identifier): ?Employee
    {
        if (is_numeric($identifier)) {
            $emp = Employee::query()->with('permissions')->find((int) $identifier);
            if ($emp) {
                return $emp;
            }
        }

        return Employee::query()
            ->with('permissions')
            ->where('employee_id', trim((string) $identifier))
            ->first();
    }

    /**
     * Validate phone format (+92 followed by 10 digits) when non-empty.
     */
    protected function validatePhoneFormat(string $cleanPhone): ?JsonResponse
    {
        if ($cleanPhone === '') {
            return null;
        }

        if (! str_starts_with($cleanPhone, '+92')) {
            return ApiResponse::error(
                'Phone number must start with "+92" (e.g. +923001234567).',
                ['Invalid phone prefix'],
                400
            );
        }

        $len = strlen($cleanPhone);
        if ($len !== 13) {
            return ApiResponse::error(
                "Phone number must be exactly 13 characters (received {$len}).",
                ['Invalid phone length'],
                400
            );
        }

        if (! preg_match('/^\+92\d{10}$/', $cleanPhone)) {
            return ApiResponse::error(
                'Phone number must be +92 followed by 10 digits.',
                ['Invalid phone digits'],
                400
            );
        }

        return null;
    }

    /**
     * GET /api/v1/employees
     */
    public function index(): JsonResponse
    {
        $employees = Employee::query()
            ->with('permissions')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $data = $employees
            ->map(fn (Employee $emp) => $emp->toProfileArray())
            ->values()
            ->all();

        return ApiResponse::success('Employees list retrieved successfully', $data);
    }

    /**
     * GET /api/v1/employees/{id}
     */
    public function show(string $id): JsonResponse
    {
        $employee = $this->findEmployee($id);
        if (! $employee) {
            return ApiResponse::error('Employee not found', ['No employee matches identifier'], 404);
        }

        return ApiResponse::success('Employee details retrieved', $employee->toProfileArray());
    }

    /**
     * POST /api/v1/employees
     */
    public function store(Request $request): JsonResponse
    {
        $name = trim((string) $request->input('name', ''));
        $username = strtolower(trim((string) $request->input('username', '')));
        $email = strtolower(trim((string) $request->input('email', '')));
        $password = (string) $request->input('password', '');
        $role = (string) $request->input('role', PharmacyConstants::USER_ROLES['EMPLOYEE']);
        $status = (string) $request->input('status', PharmacyConstants::EMPLOYEE_STATUS['ACTIVE']);
        $phone = trim((string) $request->input('phone', ''));
        $customEmployeeId = trim((string) $request->input('employeeId', ''));
        $permissions = $request->input('permissions');

        if ($name === '' || $username === '' || $email === '' || $password === '') {
            return ApiResponse::error(
                'Name, username, email, and password are required fields.',
                ['Missing required employee parameters'],
                400
            );
        }

        if (! preg_match('/^[a-zA-Z\s]+$/', $name)) {
            return ApiResponse::error(
                'Full name cannot contain numbers or special characters. Alphabetic characters only.',
                ['Invalid name format'],
                400
            );
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ApiResponse::error('Please enter a valid email address.', ['Invalid email format'], 400);
        }

        if (strlen($password) < 4) {
            return ApiResponse::error('Password must be at least 4 characters long.', ['Password too short'], 400);
        }

        if ($phoneError = $this->validatePhoneFormat($phone)) {
            return $phoneError;
        }

        if (! in_array($role, [PharmacyConstants::USER_ROLES['ADMIN'], PharmacyConstants::USER_ROLES['EMPLOYEE']], true)) {
            return ApiResponse::error("Invalid role '{$role}'.", ['Allowed roles: Admin, Employee'], 400);
        }

        if (! in_array($status, [PharmacyConstants::EMPLOYEE_STATUS['ACTIVE'], PharmacyConstants::EMPLOYEE_STATUS['INACTIVE']], true)) {
            return ApiResponse::error("Invalid status '{$status}'.", ['Allowed statuses: Active, Inactive'], 400);
        }

        $existing = Employee::query()
            ->where('username', $username)
            ->orWhere('email', $email)
            ->first();

        if ($existing) {
            $field = $existing->username === $username ? 'Username' : 'Email';

            return ApiResponse::error("{$field} is already in use.", ["Duplicate {$field}"], 409);
        }

        if ($customEmployeeId !== '' && Employee::query()->where('employee_id', $customEmployeeId)->exists()) {
            return ApiResponse::error("Employee ID '{$customEmployeeId}' is already in use.", ['Duplicate employeeId'], 409);
        }

        $employee = DB::transaction(function () use (
            $customEmployeeId,
            $name,
            $username,
            $email,
            $phone,
            $password,
            $role,
            $status,
            $permissions
        ): Employee {
            $emp = Employee::query()->create([
                'employee_id' => $customEmployeeId !== '' ? $customEmployeeId : Employee::generateNextEmployeeId(),
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'phone' => $phone,
                'password' => $password,
                'role' => $role,
                'status' => $status,
            ]);

            Permission::seedDefaultsForEmployee($emp, $emp->role);

            if (is_array($permissions) && ! empty($permissions)) {
                Permission::syncForEmployee($emp, $permissions);
            }

            return $emp->load('permissions');
        });

        return ApiResponse::created("Employee '{$employee->name}' created successfully", $employee->toProfileArray());
    }

    /**
     * PUT /api/v1/employees/{id}
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $employee = $this->findEmployee($id);
        if (! $employee) {
            return ApiResponse::error('Employee not found', ['No employee matches identifier'], 404);
        }

        $name = $request->has('name') ? trim((string) $request->input('name')) : null;
        $username = $request->has('username') ? strtolower(trim((string) $request->input('username'))) : null;
        $email = $request->has('email') ? strtolower(trim((string) $request->input('email'))) : null;
        $role = $request->input('role');
        $status = $request->input('status');
        $phone = $request->has('phone') ? trim((string) $request->input('phone')) : null;
        $employeeCode = $request->has('employeeId') ? trim((string) $request->input('employeeId')) : null;
        $newPassword = $request->input('password');
        $permissions = $request->input('permissions');

        // Prevent demoting or deactivating the last active Administrator
        if ($employee->isAdmin() && $employee->isActive()) {
            $demoting = $role !== null && $role !== PharmacyConstants::USER_ROLES['ADMIN'];
            $deactivating = $status !== null && $status !== PharmacyConstants::EMPLOYEE_STATUS['ACTIVE'];

            if ($demoting || $deactivating) {
                $activeAdminCount = Employee::query()
                    ->where('role', PharmacyConstants::USER_ROLES['ADMIN'])
                    ->where('status', PharmacyConstants::EMPLOYEE_STATUS['ACTIVE'])
                    ->count();

                if ($activeAdminCount <= 1) {
                    $msg = $demoting
                        ? 'Operation Denied: Cannot demote the last active Administrator account.'
                        : 'Operation Denied: Cannot deactivate the last active Administrator account.';

                    return ApiResponse::error($msg, ['System requires at least one active Administrator'], 400);
                }
            }
        }

        if ($name !== null && $name !== '') {
            if (! preg_match('/^[a-zA-Z\s]+$/', $name)) {
                return ApiResponse::error(
                    'Full name cannot contain numbers or special characters. Alphabetic characters only.',
                    ['Invalid name format'],
                    400
                );
            }
            $employee->name = $name;
        }

        if ($username !== null && $username !== '' && $username !== $employee->username) {
            if (Employee::query()->where('username', $username)->where('id', '!=', $employee->id)->exists()) {
                return ApiResponse::error('Username is already in use.', ['Duplicate Username'], 409);
            }
            $employee->username = $username;
        }

        if ($email !== null && $email !== '' && $email !== $employee->email) {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ApiResponse::error('Please enter a valid email address.', ['Invalid email format'], 400);
            }
            if (Employee::query()->where('email', $email)->where('id', '!=', $employee->id)->exists()) {
                return ApiResponse::error('Email is already in use.', ['Duplicate Email'], 409);
            }
            $employee->email = $email;
        }

        if ($phone !== null) {
            if ($phoneError = $this->validatePhoneFormat($phone)) {
                return $phoneError;
            }
            $employee->phone = $phone;
        }

        if ($role !== null && in_array($role, [PharmacyConstants::USER_ROLES['ADMIN'], PharmacyConstants::USER_ROLES['EMPLOYEE']], true)) {
            $employee->role = $role;
        }

        if ($status !== null && in_array($status, [PharmacyConstants::EMPLOYEE_STATUS['ACTIVE'], PharmacyConstants::EMPLOYEE_STATUS['INACTIVE']], true)) {
            $employee->status = $status;
        }

        if ($employeeCode !== null && $employeeCode !== '' && $employeeCode !== $employee->employee_id) {
            if (Employee::query()->where('employee_id', $employeeCode)->where('id', '!=', $employee->id)->exists()) {
                return ApiResponse::error("Employee ID '{$employeeCode}' is already in use.", ['Duplicate employeeId'], 409);
            }
            $employee->employee_id = $employeeCode;
        }

        if ($newPassword !== null && $newPassword !== '') {
            if (strlen((string) $newPassword) < 4) {
                return ApiResponse::error('Password must be at least 4 characters long.', ['Password too short'], 400);
            }
            $employee->password = (string) $newPassword;
        }

        DB::transaction(function () use ($employee, $permissions): void {
            $employee->save();

            if (is_array($permissions) && ! empty($permissions)) {
                Permission::syncForEmployee($employee, $permissions);
            }
        });

        $employee->load('permissions');

        return ApiResponse::success('Employee updated successfully', $employee->toProfileArray(true));
    }

    /**
     * DELETE /api/v1/employees/{id}
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $employee = $this->findEmployee($id);
        if (! $employee) {
            return ApiResponse::error('Employee not found', ['No employee matches identifier'], 404);
        }

        $actor = $request->user() ?? Auth::user();
        if ($actor instanceof Employee && $actor->id === $employee->id) {
            return ApiResponse::error(
                'Operation Denied: You cannot delete your own active administrator account.',
                ['Self-deletion forbidden'],
                400
            );
        }

        if ($employee->isAdmin() && $employee->isActive()) {
            $activeAdminCount = Employee::query()
                ->where('role', PharmacyConstants::USER_ROLES['ADMIN'])
                ->where('status', PharmacyConstants::EMPLOYEE_STATUS['ACTIVE'])
                ->count();

            if ($activeAdminCount <= 1) {
                return ApiResponse::error(
                    'Operation Denied: Cannot delete the last active Administrator account. System must maintain at least one Admin.',
                    ['Last Admin deletion forbidden'],
                    400
                );
            }
        }

        $deletedName = $employee->name;
        $employee->delete(); // Cascades to permissions via InnoDB FK

        return ApiResponse::success("Employee '{$deletedName}' deleted successfully", (object) []);
    }

    /**
     * PATCH /api/v1/employees/{id}/status
     */
    public function toggleStatus(string $id): JsonResponse
    {
        $employee = $this->findEmployee($id);
        if (! $employee) {
            return ApiResponse::error('Employee not found', ['No employee matches identifier'], 404);
        }

        $newStatus = $employee->isActive()
            ? PharmacyConstants::EMPLOYEE_STATUS['INACTIVE']
            : PharmacyConstants::EMPLOYEE_STATUS['ACTIVE'];

        if ($employee->isAdmin() && $newStatus === PharmacyConstants::EMPLOYEE_STATUS['INACTIVE']) {
            $activeAdminCount = Employee::query()
                ->where('role', PharmacyConstants::USER_ROLES['ADMIN'])
                ->where('status', PharmacyConstants::EMPLOYEE_STATUS['ACTIVE'])
                ->count();

            if ($activeAdminCount <= 1) {
                return ApiResponse::error(
                    'Operation Denied: Cannot deactivate the last active Administrator account.',
                    ['System must maintain at least one active Admin'],
                    400
                );
            }
        }

        $employee->status = $newStatus;
        $employee->save();

        return ApiResponse::success("Employee status updated to '{$newStatus}'", [
            '_id' => $employee->id,
            'id' => $employee->id,
            'employeeId' => $employee->employee_id,
            'name' => $employee->name,
            'username' => $employee->username,
            'status' => $employee->status,
        ]);
    }
}
