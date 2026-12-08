<?php

namespace Tests\Feature\Rbac;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Rbac;

class GrantSuperAdminTest extends RbacTestCase
{
    public function test_it_requires_explicit_confirmation(): void
    {
        $user = User::factory()->admin()->create(['email' => 'owner@example.com']);

        $this->artisan('rbac:grant-super-admin', ['email' => 'owner@example.com'])
            ->assertExitCode(1);

        $this->assertFalse($user->fresh()->hasRole(Rbac::SUPER_ADMIN));
    }

    public function test_it_grants_the_role_and_writes_an_audit_record(): void
    {
        $user = User::factory()->admin()->create(['email' => 'owner@example.com']);

        $this->artisan('rbac:grant-super-admin', [
            'email' => 'owner@example.com',
            '--confirm' => true,
        ])->assertSuccessful();

        $this->assertTrue($user->fresh()->hasRole(Rbac::SUPER_ADMIN));
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'staff.role.assigned')
                ->where('model_id', $user->id)
                ->exists()
        );
    }

    public function test_it_refuses_a_non_admin_account(): void
    {
        $customer = User::factory()->create(['email' => 'customer@example.com']);

        $this->artisan('rbac:grant-super-admin', [
            'email' => 'customer@example.com',
            '--confirm' => true,
        ])->assertExitCode(1);

        $this->assertFalse($customer->fresh()->hasRole(Rbac::SUPER_ADMIN));
    }

    public function test_it_reports_an_unknown_email(): void
    {
        $this->artisan('rbac:grant-super-admin', [
            'email' => 'missing@example.com',
            '--confirm' => true,
        ])->assertExitCode(1);
    }
}
