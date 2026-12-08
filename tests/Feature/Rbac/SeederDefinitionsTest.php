<?php

namespace Tests\Feature\Rbac;

use App\Models\User;
use App\Support\Rbac;
use Database\Seeders\RbacSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SeederDefinitionsTest extends RbacTestCase
{
    public function test_seeder_creates_definitions_without_assigning_users(): void
    {
        $user = User::factory()->admin()->create();

        // setUp already seeded; run again to prove idempotency.
        $this->seed(RbacSeeder::class);

        $this->assertSame(3, Role::whereIn('name', Rbac::STAFF_ROLES)->count());
        $this->assertSame(21, Permission::whereIn('name', Rbac::PERMISSIONS)->count());
        $this->assertSame(0, $user->roles()->count());
        $this->assertDatabaseCount('model_has_roles', 0);
    }

    public function test_seeder_does_not_create_the_legacy_export_permission(): void
    {
        $this->assertFalse(Permission::where('name', 'reports.export')->exists());
    }

    public function test_seeder_syncs_each_role_to_the_approved_matrix(): void
    {
        foreach (Rbac::rolePermissions() as $roleName => $permissions) {
            $this->assertEqualsCanonicalizing(
                $permissions,
                Role::findByName($roleName, 'web')->permissions->pluck('name')->all()
            );
        }
    }

    public function test_seeder_removes_stale_role_permissions_but_keeps_direct_user_grants(): void
    {
        $user = User::factory()->admin()->create();
        $user->givePermissionTo('products.view');

        $stale = Permission::findOrCreate('legacy.export', 'web');
        Role::findByName(Rbac::CATALOG_MANAGER, 'web')->givePermissionTo($stale);

        $this->seed(RbacSeeder::class);

        $catalogManager = Role::findByName(Rbac::CATALOG_MANAGER, 'web');

        $this->assertFalse($catalogManager->permissions->contains('name', 'legacy.export'));
        $this->assertTrue($user->fresh()->hasDirectPermission('products.view'));
        $this->assertSame(0, $user->fresh()->roles()->count());
    }
}
