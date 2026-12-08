<?php

namespace App\Models;

use App\Constants\PharmacyConstants;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Employee extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'employees';

    protected $fillable = [
        'employee_id',
        'name',
        'username',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'sidebar_collapsed',
        'two_factor_enabled',
        'email_verified_at',
        'last_login_at',
        'last_login_ip',
        'failed_login_attempts',
        'locked_until',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'sidebar_collapsed' => 'boolean',
            'two_factor_enabled' => 'boolean',
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'failed_login_attempts' => 'integer',
            'locked_until' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $employee): void {
            if (! empty($employee->username)) {
                $employee->username = strtolower(trim($employee->username));
            }
            if (! empty($employee->email)) {
                $employee->email = strtolower(trim($employee->email));
            }
            if ($employee->phone === null) {
                $employee->phone = '';
            }
            if (empty($employee->employee_id)) {
                $employee->employee_id = self::generateNextEmployeeId();
            }
        });
    }

    /**
     * Generate the next unique EMP-00X identifier.
     */
    public static function generateNextEmployeeId(): string
    {
        $maxId = (int) self::query()->max('id');
        $nextNumber = $maxId + 1;
        $candidate = sprintf('EMP-%03d', $nextNumber);

        while (self::query()->where('employee_id', $candidate)->exists()) {
            $nextNumber++;
            $candidate = sprintf('EMP-%03d', $nextNumber);
        }

        return $candidate;
    }

    /**
     * Relationship: One Employee has 5 module Permission rows.
     */
    public function permissions(): HasMany
    {
        return $this->hasMany(Permission::class, 'employee_id');
    }

    public function posCart(): HasOne
    {
        return $this->hasOne(PosCart::class, 'employee_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === PharmacyConstants::USER_ROLES['ADMIN'];
    }

    public function isActive(): bool
    {
        return $this->status === PharmacyConstants::EMPLOYEE_STATUS['ACTIVE'];
    }

    /**
     * Check whether this employee can perform $action on $module.
     */
    public function hasPermission(string $module, string $action = 'view'): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        if ($this->isAdmin()) {
            return true;
        }

        $map = $this->permissionsMap();

        return (bool) ($map[$module][$action] ?? false);
    }

    /**
     * Return structured module permission matrix matching backEnd/controller/authController.js.
     */
    public function permissionsMap(bool $includeCanAliases = false): array
    {
        $rows = $this->relationLoaded('permissions')
            ? $this->permissions
            : $this->permissions()->get();

        if ($rows->isEmpty() && $this->exists) {
            Permission::seedDefaultsForEmployee($this);
            $rows = $this->permissions()->get();
            $this->setRelation('permissions', $rows);
        }

        $map = [];
        foreach ($rows as $perm) {
            $entry = [
                'view' => (bool) $perm->can_view,
                'add' => (bool) $perm->can_add,
                'edit' => (bool) $perm->can_edit,
                'delete' => (bool) $perm->can_delete,
            ];

            if ($includeCanAliases) {
                $entry['canView'] = (bool) $perm->can_view;
                $entry['canAdd'] = (bool) $perm->can_add;
                $entry['canEdit'] = (bool) $perm->can_edit;
                $entry['canDelete'] = (bool) $perm->can_delete;
            }

            $map[$perm->module_name] = $entry;
        }

        return $map;
    }

    /**
     * Format employee profile payload matching the Node/Express API contract.
     */
    public function toProfileArray(bool $includeCanAliases = false): array
    {
        $displayEmployeeId = $this->employee_id ?: sprintf('EMP-%03d', $this->id);

        return [
            '_id' => $this->id,
            'id' => $this->id,
            'employeeId' => $displayEmployeeId,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'phone' => $this->phone ?? '',
            'role' => $this->role,
            'status' => $this->status,
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
            'permissions' => $this->permissionsMap($includeCanAliases),
        ];
    }
}
