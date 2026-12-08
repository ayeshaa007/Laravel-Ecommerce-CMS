<?php

namespace Tests\Feature\Rbac;

use App\Models\User;
use App\Support\Rbac;
use Spatie\Permission\Models\Role;

class PreflightTest extends RbacTestCase
{
    public function test_preflight_passes_with_a_super_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole(Rbac::SUPER_ADMIN);

        $this->artisan('rbac:preflight')->assertSuccessful();
    }

    public function test_preflight_warns_when_no_super_admin_exists(): void
    {
        $this->artisan('rbac:preflight')
            ->expectsOutputToContain('No Super Admin exists')
            ->assertSuccessful();
    }

    public function test_preflight_can_require_a_super_admin(): void
    {
        $this->artisan('rbac:preflight', ['--require-super-admin' => true])
            ->assertExitCode(1);
    }

    public function test_preflight_detects_matrix_drift(): void
    {
        Role::findByName(Rbac::CATALOG_MANAGER, 'web')->revokePermissionTo('inventory.export');

        $this->artisan('rbac:preflight')
            ->expectsOutputToContain('matrix drift')
            ->assertExitCode(1);
    }
}
