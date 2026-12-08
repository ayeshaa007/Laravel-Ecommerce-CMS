<?php

namespace Database\Seeders;

use App\Support\Rbac;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates role and permission definitions and configures role permissions.
 *
 * It intentionally does not assign any role to any user and never touches
 * model_has_permissions, so direct user grants survive a re-run. Legacy role
 * migrations and approved staff onboarding are separate operations:
 *   php artisan rbac:merge-legacy-roles
 *   php artisan rbac:apply-role-map {file}
 */
class RbacSeeder extends Seeder
{
    public const SUPER_ADMIN = Rbac::SUPER_ADMIN;
    public const CATALOG_MANAGER = Rbac::CATALOG_MANAGER;
    public const ORDER_MANAGER = Rbac::ORDER_MANAGER;
    public const ORDER_SPECIALIST = self::ORDER_MANAGER;

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function () {
            foreach (Rbac::PERMISSIONS as $permission) {
                Permission::findOrCreate($permission, 'web');
            }

            foreach (Rbac::rolePermissions() as $roleName => $permissions) {
                // syncPermissions updates role_has_permissions only. It does
                // not touch model_has_permissions or any user assignment.
                Role::findOrCreate($roleName, 'web')->syncPermissions($permissions);
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
