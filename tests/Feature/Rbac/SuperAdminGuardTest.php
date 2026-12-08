<?php

namespace Tests\Feature\Rbac;

use App\Models\User;
use App\Services\StaffRoleService;
use App\Support\Rbac;
use App\Support\SuperAdminGuard;
use DomainException;

class SuperAdminGuardTest extends RbacTestCase
{
    public function test_last_super_admin_cannot_be_removed(): void
    {
        $user = User::factory()->admin()->create();
        $service = app(StaffRoleService::class);
        $service->assign($user, Rbac::SUPER_ADMIN);

        $this->expectException(DomainException::class);

        $service->remove($user->fresh(), Rbac::SUPER_ADMIN);
    }

    public function test_last_super_admin_cannot_be_deleted(): void
    {
        $user = User::factory()->admin()->create();
        app(StaffRoleService::class)->assign($user, Rbac::SUPER_ADMIN);

        $this->expectException(DomainException::class);

        $user->fresh()->delete();
    }

    public function test_last_super_admin_cannot_be_demoted_via_sync(): void
    {
        $user = User::factory()->admin()->create();
        $service = app(StaffRoleService::class);
        $service->assign($user, Rbac::SUPER_ADMIN);

        $this->expectException(DomainException::class);

        $service->sync($user->fresh(), [Rbac::CATALOG_MANAGER]);
    }

    public function test_last_super_admin_cannot_be_deleted_through_the_service(): void
    {
        $user = User::factory()->admin()->create();
        $service = app(StaffRoleService::class);
        $service->assign($user, Rbac::SUPER_ADMIN);

        $this->expectException(DomainException::class);

        $service->deleteUser($user->fresh());
    }

    public function test_one_of_two_super_admins_can_be_removed(): void
    {
        $first = User::factory()->admin()->create();
        $second = User::factory()->admin()->create();
        $service = app(StaffRoleService::class);

        $service->assign($first, Rbac::SUPER_ADMIN);
        $service->assign($second, Rbac::SUPER_ADMIN);

        $service->remove($first->fresh(), Rbac::SUPER_ADMIN);

        $this->assertSame(1, SuperAdminGuard::count());
        $this->assertFalse($first->fresh()->hasRole(Rbac::SUPER_ADMIN));
        $this->assertTrue($second->fresh()->hasRole(Rbac::SUPER_ADMIN));
    }
}
