<?php

namespace App\Models;

use App\Constants\PharmacyConstants;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Permission extends Model
{
    protected $table = 'permissions';

    protected $fillable = [
        'employee_id',
        'module_name',
        'can_view',
        'can_add',
        'can_edit',
        'can_delete',
    ];

    protected function casts(): array
    {
        return [
            'can_view' => 'boolean',
            'can_add' => 'boolean',
            'can_edit' => 'boolean',
            'can_delete' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Initialize or reset default permissions for an employee based on their role.
     * Matches backEnd/models/Permission.js seedDefaultsForEmployee().
     */
    public static function seedDefaultsForEmployee(Employee $employee, ?string $roleOverride = null): void
    {
        $role = $roleOverride ?? $employee->role ?? PharmacyConstants::USER_ROLES['EMPLOYEE'];
        $template = $role === PharmacyConstants::USER_ROLES['ADMIN']
            ? PharmacyConstants::DEFAULT_ADMIN_PERMISSIONS
            : PharmacyConstants::DEFAULT_EMPLOYEE_PERMISSIONS;

        foreach (PharmacyConstants::PERMISSION_MODULE_LIST as $moduleName) {
            $defaults = $template[$moduleName] ?? [
                'view' => false,
                'add' => false,
                'edit' => false,
                'delete' => false,
            ];

            self::query()->updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'module_name' => $moduleName,
                ],
                [
                    'can_view' => (bool) ($defaults['view'] ?? false),
                    'can_add' => (bool) ($defaults['add'] ?? false),
                    'can_edit' => (bool) ($defaults['edit'] ?? false),
                    'can_delete' => (bool) ($defaults['delete'] ?? false),
                ]
            );
        }
    }

    /**
     * Sync incoming permission map or array payload for an employee.
     * Supports both `{ medicines: { view: true, ... } }` and `[{ moduleName: 'medicines', canView: true, ... }]`.
     */
    public static function syncForEmployee(Employee $employee, array $incoming): void
    {
        if (array_is_list($incoming)) {
            foreach ($incoming as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $moduleName = $item['moduleName'] ?? $item['module_name'] ?? null;
                if ($moduleName && in_array($moduleName, PharmacyConstants::PERMISSION_MODULE_LIST, true)) {
                    self::upsertModuleRow($employee->id, $moduleName, $item);
                }
            }

            return;
        }

        foreach ($incoming as $moduleName => $perms) {
            if (is_array($perms) && in_array($moduleName, PharmacyConstants::PERMISSION_MODULE_LIST, true)) {
                self::upsertModuleRow($employee->id, $moduleName, $perms);
            }
        }
    }

    protected static function upsertModuleRow(int $employeeId, string $moduleName, array $perms): void
    {
        $canView = array_key_exists('canView', $perms)
            ? (bool) $perms['canView']
            : (array_key_exists('can_view', $perms) ? (bool) $perms['can_view'] : (bool) ($perms['view'] ?? false));

        $canAdd = array_key_exists('canAdd', $perms)
            ? (bool) $perms['canAdd']
            : (array_key_exists('can_add', $perms) ? (bool) $perms['can_add'] : (bool) ($perms['add'] ?? false));

        $canEdit = array_key_exists('canEdit', $perms)
            ? (bool) $perms['canEdit']
            : (array_key_exists('can_edit', $perms) ? (bool) $perms['can_edit'] : (bool) ($perms['edit'] ?? false));

        $canDelete = array_key_exists('canDelete', $perms)
            ? (bool) $perms['canDelete']
            : (array_key_exists('can_delete', $perms) ? (bool) $perms['can_delete'] : (bool) ($perms['delete'] ?? false));

        self::query()->updateOrCreate(
            [
                'employee_id' => $employeeId,
                'module_name' => $moduleName,
            ],
            [
                'can_view' => $canView,
                'can_add' => $canAdd,
                'can_edit' => $canEdit,
                'can_delete' => $canDelete,
            ]
        );
    }
}
