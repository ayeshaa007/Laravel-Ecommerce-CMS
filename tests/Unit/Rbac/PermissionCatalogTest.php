<?php

namespace Tests\Unit\Rbac;

use App\Support\Rbac;
use Tests\TestCase;

class PermissionCatalogTest extends TestCase
{
    public function test_catalog_contains_21_unique_permissions(): void
    {
        $this->assertCount(21, Rbac::PERMISSIONS);
        $this->assertSame(
            Rbac::PERMISSIONS,
            array_values(array_unique(Rbac::PERMISSIONS))
        );
    }

    public function test_role_matrix_uses_only_catalog_permissions(): void
    {
        foreach (Rbac::rolePermissions() as $role => $permissions) {
            $this->assertContains($role, Rbac::STAFF_ROLES);

            foreach ($permissions as $permission) {
                $this->assertContains($permission, Rbac::PERMISSIONS);
            }
        }
    }

    public function test_approved_role_matrix_is_exact(): void
    {
        $this->assertSame([
            Rbac::SUPER_ADMIN => Rbac::PERMISSIONS,
            Rbac::CATALOG_MANAGER => [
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
            Rbac::ORDER_MANAGER => [
                'dashboard.view',
                'products.view',
                'stock.view',
                'orders.view',
                'orders.status.update',
                'orders.export',
                'customers.view',
                'analytics.view',
            ],
        ], Rbac::rolePermissions());
    }

    public function test_catalog_manager_has_no_order_customer_or_revenue_access(): void
    {
        $permissions = Rbac::rolePermissions()[Rbac::CATALOG_MANAGER];

        $this->assertNotContains('orders.view', $permissions);
        $this->assertNotContains('orders.export', $permissions);
        $this->assertNotContains('customers.view', $permissions);
        $this->assertNotContains('analytics.view', $permissions);
        $this->assertContains('inventory.export', $permissions);
    }

    public function test_order_manager_has_no_catalog_write_or_audit_access(): void
    {
        $permissions = Rbac::rolePermissions()[Rbac::ORDER_MANAGER];

        $this->assertNotContains('products.create', $permissions);
        $this->assertNotContains('products.edit', $permissions);
        $this->assertNotContains('products.delete', $permissions);
        $this->assertNotContains('audit.view', $permissions);
        $this->assertContains('orders.export', $permissions);
    }

    public function test_delete_permissions_are_reserved_for_super_admin(): void
    {
        $deletePermissions = [
            'products.delete',
            'categories.delete',
            'orders.delete',
            'customers.delete',
        ];

        $matrix = Rbac::rolePermissions();

        foreach ($deletePermissions as $permission) {
            $this->assertContains($permission, $matrix[Rbac::SUPER_ADMIN]);
            $this->assertNotContains($permission, $matrix[Rbac::CATALOG_MANAGER]);
            $this->assertNotContains($permission, $matrix[Rbac::ORDER_MANAGER]);
        }
    }

    public function test_staff_management_and_audit_access_are_super_admin_only(): void
    {
        $matrix = Rbac::rolePermissions();

        foreach (['staff.manage', 'audit.view'] as $permission) {
            $this->assertContains($permission, $matrix[Rbac::SUPER_ADMIN]);
            $this->assertNotContains($permission, $matrix[Rbac::CATALOG_MANAGER]);
            $this->assertNotContains($permission, $matrix[Rbac::ORDER_MANAGER]);
        }
    }
}
