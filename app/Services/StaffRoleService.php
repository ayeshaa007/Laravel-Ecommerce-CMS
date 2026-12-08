<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Rbac;
use App\Support\SuperAdminGuard;
use DomainException;
use Illuminate\Support\Facades\DB;

class StaffRoleService
{
    public function assign(User $user, string $role, ?User $actor = null, string $source = 'web'): void
    {
        $this->assertStaffAccount($user);
        $this->assertRole($role);

        DB::transaction(function () use ($user, $role, $actor, $source) {
            SuperAdminGuard::lockRole();

            $before = $this->roleSnapshot($user);

            $user->assignRole($role);

            $after = $this->roleSnapshot($user);

            $this->assertNotSelfChange($user, $actor, $before, $after);

            $this->audit('staff.role.assigned', $user, $before, $after, $actor, $source, $role);
        });
    }

    public function remove(User $user, string $role, ?User $actor = null, string $source = 'web'): void
    {
        $this->assertStaffAccount($user);
        $this->assertRole($role);

        DB::transaction(function () use ($user, $role, $actor, $source) {
            SuperAdminGuard::lockRole();

            if ($role === Rbac::SUPER_ADMIN) {
                SuperAdminGuard::assertCanRemove($user);
            }

            $before = $this->roleSnapshot($user);

            $user->removeRole($role);

            $after = $this->roleSnapshot($user);

            $this->assertNotSelfChange($user, $actor, $before, $after);

            $this->audit('staff.role.removed', $user, $before, $after, $actor, $source, $role);
        });
    }

    public function sync(User $user, array $roles, ?User $actor = null, string $source = 'web'): void
    {
        $this->assertStaffAccount($user);

        $roles = array_values(array_unique($roles));

        foreach ($roles as $role) {
            $this->assertRole($role);
        }

        DB::transaction(function () use ($user, $roles, $actor, $source) {
            SuperAdminGuard::lockRole();

            $before = $this->roleSnapshot($user);

            $removingSuperAdmin = in_array(Rbac::SUPER_ADMIN, $before, true)
                && ! in_array(Rbac::SUPER_ADMIN, $roles, true);

            if ($removingSuperAdmin) {
                SuperAdminGuard::assertCanRemove($user);
            }

            $user->syncRoles($roles);

            $after = $this->roleSnapshot($user);

            $this->assertNotSelfChange($user, $actor, $before, $after);

            $this->audit(
                'staff.roles.synced',
                $user,
                $before,
                $after,
                $actor,
                $source,
                $roles === [] ? null : implode(', ', $roles)
            );
        });
    }

    /**
     * Dedicated legacy-role migration path. Keeps the old role name out of
     * RbacSeeder while still routing every user change through this service.
     */
    public function replaceLegacyRole(
        User $user,
        string $oldRole,
        string $newRole,
        ?User $actor = null,
        string $source = 'cli:merge-legacy-roles'
    ): void {
        $this->assertStaffAccount($user);
        $this->assertRole($newRole);

        DB::transaction(function () use ($user, $oldRole, $newRole, $actor, $source) {
            SuperAdminGuard::lockRole();

            $before = $this->roleSnapshot($user);

            $user->assignRole($newRole);

            if ($user->hasRole($oldRole)) {
                if ($oldRole === Rbac::SUPER_ADMIN) {
                    SuperAdminGuard::assertCanRemove($user);
                }

                $user->removeRole($oldRole);
            }

            $after = $this->roleSnapshot($user);

            $this->assertNotSelfChange($user, $actor, $before, $after);

            $this->audit(
                'staff.role.migrated',
                $user,
                $before,
                $after,
                $actor,
                $source,
                "{$oldRole} -> {$newRole}"
            );
        });
    }

    public function deleteUser(User $user, ?User $actor = null, string $source = 'web'): void
    {
        DB::transaction(function () use ($user, $actor, $source) {
            SuperAdminGuard::lockRole();
            SuperAdminGuard::assertCanDelete($user);

            if ($actor !== null && $actor->is($user)) {
                throw new DomainException('You cannot delete your own account.');
            }

            $before = $this->roleSnapshot($user);

            $user->delete();

            $this->audit(
                'staff.user.deleted',
                $user,
                $before,
                [],
                $actor,
                $source,
                'deleted',
                'Account deleted'
            );
        });
    }

    private function assertStaffAccount(User $user): void
    {
        if ($user->role !== 'admin') {
            throw new DomainException('Staff roles can only be assigned to admin accounts.');
        }
    }

    private function assertRole(string $role): void
    {
        if (! in_array($role, Rbac::STAFF_ROLES, true)) {
            throw new DomainException("Unknown staff role: {$role}");
        }
    }

    /**
     * A staff member must never be able to change their own role or strip
     * their own access. This is a second line of defence behind the web
     * controller and also protects future callers of the service.
     */
    private function assertNotSelfChange(User $user, ?User $actor, array $before, array $after): void
    {
        if ($actor === null || ! $actor->is($user)) {
            return;
        }

        if ($before === $after) {
            return;
        }

        throw new DomainException(
            'You cannot change your own staff role or remove your own staff access. Ask another administrator.'
        );
    }

    /**
     * The canonical staff roles currently attached to the account, ordered
     * by the approved matrix rather than by pivot insertion order.
     */
    private function roleSnapshot(User $user): array
    {
        $names = $user->fresh()?->getRoleNames()->all() ?? [];

        return array_values(array_filter(
            Rbac::STAFF_ROLES,
            fn (string $role) => in_array($role, $names, true)
        ));
    }

    private function roleLabel(array $roles): string
    {
        return $roles === [] ? 'Unmapped' : implode(', ', $roles);
    }

    private function audit(
        string $action,
        User $user,
        array $before,
        array $after,
        ?User $actor,
        string $source,
        ?string $role = null,
        ?string $newLabel = null
    ): void {
        $new = [
            'old_role' => $this->roleLabel($before),
            'new_role' => $newLabel ?? $this->roleLabel($after),
            'source' => $source,
        ];

        if ($role !== null) {
            $new['role'] = $role;
        }

        AuditLog::recordSystem(
            $action,
            $user,
            ['roles' => $before],
            $new,
            $actor?->id
        );
    }
}
