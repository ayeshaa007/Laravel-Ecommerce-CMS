<?php

namespace Tests\Feature\Rbac;

use App\Models\User;
use App\Support\Rbac;
use Spatie\Permission\Models\Role;

class MergeLegacyRolesTest extends RbacTestCase
{
    public function test_legacy_role_users_move_to_the_canonical_role(): void
    {
        $oldRole = Role::findOrCreate('Catalog & Inventory Manager', 'web');
        $user = User::factory()->admin()->create();
        $user->assignRole($oldRole);

        $this->artisan('rbac:merge-legacy-roles', [
            '--confirm' => true,
        ])->assertSuccessful();

        $this->assertTrue($user->fresh()->hasRole(Rbac::CATALOG_MANAGER));
        $this->assertFalse($user->fresh()->hasRole('Catalog & Inventory Manager'));
    }
}
