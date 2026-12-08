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

class PermissionController extends Controller
{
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
     * GET /api/v1/permissions
     */
    public function index(): JsonResponse
    {
        return ApiResponse::success('Permission schema retrieved', [
            'modules' => PharmacyConstants::PERMISSION_MODULE_LIST,
            'actions' => PharmacyConstants::PERMISSION_ACTION_LIST,
            'defaultAdmin' => PharmacyConstants::DEFAULT_ADMIN_PERMISSIONS,
            'defaultEmployee' => PharmacyConstants::DEFAULT_EMPLOYEE_PERMISSIONS,
        ]);
    }

    /**
     * GET /api/v1/permissions/{employeeId}
     */
    public function show(Request $request, string $employeeId): JsonResponse
    {
        $employee = $this->findEmployee($employeeId);
        if (! $employee) {
            return ApiResponse::error('Employee not found', ['No employee matches identifier'], 404);
        }

        /** @var Employee $actor */
        $actor = $request->user() ?? Auth::user();
        if (! $actor->isAdmin() && $actor->id !== $employee->id) {
            return ApiResponse::error(
                'Access Denied: You can only view your own permissions.',
                ['Forbidden: Cannot view other employee permissions'],
                403
            );
        }

        return ApiResponse::success("Permissions for {$employee->name}", [
            'employeeId' => $employee->id,
            'employeeCode' => $employee->employee_id,
            'name' => $employee->name,
            'username' => $employee->username,
            'role' => $employee->role,
            'status' => $employee->status,
            'permissions' => $employee->permissionsMap(true),
        ]);
    }

    /**
     * PUT /api/v1/permissions/{employeeId}
     */
    public function update(Request $request, string $employeeId): JsonResponse
    {
        $employee = $this->findEmployee($employeeId);
        if (! $employee) {
            return ApiResponse::error('Employee not found', ['No employee matches identifier'], 404);
        }

        $incoming = $request->input('permissions') ?? $request->all();
        if (! is_array($incoming) || empty($incoming)) {
            return ApiResponse::error(
                'Permissions payload must be an object of modules or an array of permissions.',
                ['Invalid permissions payload'],
                400
            );
        }

        DB::transaction(function () use ($employee, $incoming): void {
            if ($employee->permissions()->count() === 0) {
                Permission::seedDefaultsForEmployee($employee, $employee->role);
            }
            Permission::syncForEmployee($employee, $incoming);
        });

        $employee->load('permissions');

        return ApiResponse::success("Permissions updated for {$employee->name}", [
            'employeeId' => $employee->id,
            'employeeCode' => $employee->employee_id,
            'name' => $employee->name,
            'username' => $employee->username,
            'role' => $employee->role,
            'permissions' => $employee->permissionsMap(true),
        ]);
    }
}
