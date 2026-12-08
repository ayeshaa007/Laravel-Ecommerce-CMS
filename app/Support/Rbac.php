<?php

namespace App\Support;

use App\Models\User;

final class Rbac
{
    public const SUPER_ADMIN = 'Super Admin';
    public const CATALOG_MANAGER = 'Catalog Manager';
    public const ORDER_MANAGER = 'Order Manager';

    public const STAFF_ROLES = [
        self::SUPER_ADMIN,
        self::CATALOG_MANAGER,
        self::ORDER_MANAGER,
    ];

    public const PERMISSIONS = [
        'dashboard.view',
        'products.view',
        'products.create',
        'products.edit',
        'products.delete',
        'categories.view',
        'categories.create',
        'categories.edit',
        'categories.delete',
        'stock.view',
        'stock.adjust',
        'inventory.export',
        'orders.view',
        'orders.status.update',
        'orders.delete',
        'orders.export',
        'customers.view',
        'customers.delete',
        'analytics.view',
        'audit.view',
        'staff.manage',
    ];

    /**
     * Canonical role matrix. Kept as a method so the arrays can reuse
     * PERMISSIONS without relying on nested constant expressions.
     *
     * Delete permissions are archive/soft-delete actions and are intentionally
     * reserved for Super Admin in this matrix.
     */
    public static function rolePermissions(): array
    {
        return [
            self::SUPER_ADMIN => self::PERMISSIONS,
            self::CATALOG_MANAGER => [
                'dashboard.view',
                'products.view',
                'products.create',
                'products.edit',
                'categories.view',
                'categories.create',
                'categories.edit',
                'stock.view',
                'stock.adjust',
                'inventory.export',
            ],
            self::ORDER_MANAGER => [
                'dashboard.view',
                'products.view',
                'stock.view',
                'orders.view',
                'orders.status.update',
                'orders.export',
                'customers.view',
                'analytics.view',
            ],
        ];
    }

    public static function isStaff(?User $user): bool
    {
        return $user !== null && $user->hasAnyRole(self::STAFF_ROLES);
    }

    /**
     * Staff access is granted by a canonical role, or by an individually
     * reviewed direct permission grant. There is no legacy-admin fallback.
     */
    public static function hasAccess(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if (self::isStaff($user)) {
            return true;
        }

        return $user->getAllPermissions()->isNotEmpty();
    }
}
