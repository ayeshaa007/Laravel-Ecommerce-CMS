<?php

namespace Tests\Feature\Rbac;

use App\Models\User;
use App\Support\Rbac;
use Spatie\Permission\Models\Role;

class HealthCheckTest extends RbacTestCase
{
    public function test_health_check_fails_without_a_super_admin(): void
    {
        $this->artisan('rbac:health-check')->assertExitCode(1);
    }

    public function test_health_check_passes_with_a_super_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole(Rbac::SUPER_ADMIN);

        $this->artisan('rbac:health-check')->assertSuccessful();
    }

    public function test_health_check_detects_matrix_drift(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole(Rbac::SUPER_ADMIN);

        Role::findByName(Rbac::ORDER_MANAGER, 'web')->revokePermissionTo('orders.export');

        $this->artisan('rbac:health-check')
            ->expectsOutputToContain('matrix drift')
            ->assertExitCode(1);
    }
}
