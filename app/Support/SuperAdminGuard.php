<?php

namespace App\Support;

use App\Models\User;
use Spatie\Permission\Models\Role;

final class SuperAdminGuard
{
    public static function count(): int
    {
        return User::role(Rbac::SUPER_ADMIN)->count();
    }

    public static function isLast(User $user): bool
    {
        return $user->hasRole(Rbac::SUPER_ADMIN) && self::count() <= 1;
    }

    public static function assertCanRemove(User $user): void
    {
        if (self::isLast($user)) {
            throw new \DomainException('The last Super Admin cannot be removed.');
        }
    }

    public static function assertCanDelete(User $user): void
    {
        if (self::isLast($user)) {
            throw new \DomainException('The last Super Admin cannot be deleted.');
        }
    }

    /**
     * Serializes concurrent Super Admin changes. Must be called inside a
     * transaction before counting or mutating Super Admin assignments.
     */
    public static function lockRole(): void
    {
        $role = Role::query()
            ->where('name', Rbac::SUPER_ADMIN)
            ->where('guard_name', 'web')
            ->lockForUpdate()
            ->first();

        if (! $role) {
            throw new \DomainException(
                'Super Admin role is not defined. Run the RbacSeeder before changing staff roles.'
            );
        }
    }
}
