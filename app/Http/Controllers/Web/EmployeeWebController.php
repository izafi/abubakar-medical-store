<?php

namespace App\Http\Controllers\Web;

use App\Constants\PharmacyConstants;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;

class EmployeeWebController extends Controller
{
    /**
     * GET /employees
     * Render Staff & Permissions management Blade page.
     */
    public function index(): View
    {
        /** @var Employee $actor */
        $actor = Auth::user();
        $actor->load('permissions');

        $employees = Employee::query()
            ->with('permissions')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Employee $emp) => $emp->toProfileArray())
            ->values()
            ->all();

        $permissionSchema = [
            'modules' => PharmacyConstants::PERMISSION_MODULE_LIST,
            'actions' => PharmacyConstants::PERMISSION_ACTION_LIST,
            'defaultAdmin' => PharmacyConstants::DEFAULT_ADMIN_PERMISSIONS,
            'defaultEmployee' => PharmacyConstants::DEFAULT_EMPLOYEE_PERMISSIONS,
        ];

        return view('employees.index', [
            'employees' => $employees,
            'permissionSchema' => $permissionSchema,
            'currentUserProfile' => $actor->toProfileArray(),
        ]);
    }
}
