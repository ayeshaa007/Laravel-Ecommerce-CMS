<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Read-only inspection helpers shared by rbac:preflight and
 * rbac:health-check. Nothing here mutates roles, permissions, or users.
 */
final class RbacInspector
{
    public const REQUIRED_TABLES = [
        'roles',
        'permissions',
        'model_has_roles',
        'model_has_permissions',
        'role_has_permissions',
    ];

    /**
     * @return array<int, string>
     */
    public static function missingTables(): array
    {
        return array_values(array_filter(
            self::REQUIRED_TABLES,
            fn (string $table) => ! Schema::hasTable($table)
        ));
    }

    public static function auditTableExists(): bool
    {
        return Schema::hasTable('audit_logs');
    }

    public static function missingPermissions(): Collection
    {
        return collect(Rbac::PERMISSIONS)
            ->reject(fn (string $permission) => Permission::query()
                ->where('name', $permission)
                ->where('guard_name', 'web')
                ->exists())
            ->values();
    }

    /**
     * @return array<int, string>
     */
    public static function missingRoles(): array
    {
        return array_values(array_filter(
            Rbac::STAFF_ROLES,
            fn (string $role) => ! Role::query()
                ->where('name', $role)
                ->where('guard_name', 'web')
                ->exists()
        ));
    }

    /**
     * Compare each role's stored permissions with the approved matrix.
     *
     * @return array<string, array{missing: array<int, string>, extra: array<int, string>}>
     */
    public static function roleDrift(): array
    {
        $drift = [];

        foreach (Rbac::rolePermissions() as $roleName => $expected) {
            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->first();

            if (! $role) {
                continue;
            }

            $actual = $role->permissions()->pluck('name')->all();
            $expected = array_values(array_unique($expected));

            $missing = array_values(array_diff($expected, $actual));
            $extra = array_values(array_diff($actual, $expected));

            if ($missing !== [] || $extra !== []) {
                $drift[$roleName] = [
                    'missing' => $missing,
                    'extra' => $extra,
                ];
            }
        }

        return $drift;
    }

    public static function superAdminCount(): int
    {
        $roleExists = Role::query()
            ->where('name', Rbac::SUPER_ADMIN)
            ->where('guard_name', 'web')
            ->exists();

        if (! $roleExists) {
            return 0;
        }

        return User::role(Rbac::SUPER_ADMIN)->count();
    }

    public static function unmappedAdminCount(): int
    {
        return User::query()
            ->where('role', 'admin')
            ->whereDoesntHave('roles')
            ->count();
    }

    public static function distinctUserRoles(): Collection
    {
        return User::query()
            ->select('role')
            ->distinct()
            ->orderBy('role')
            ->pluck('role')
            ->filter()
            ->values();
    }
}
