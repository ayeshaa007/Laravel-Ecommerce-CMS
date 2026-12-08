<?php

namespace Tests\Feature\Rbac;

use App\Models\User;
use App\Support\Rbac;

class EnforcementTest extends RbacTestCase
{
    public function test_unmapped_admin_is_sent_to_the_pending_access_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('dashboard.admin'))
            ->assertRedirect(route('admin.pending-access'));

        $this->actingAs($admin)
            ->get(route('admin.pending-access'))
            ->assertOk()
            ->assertSee('Access pending approval');
    }

    public function test_customer_cannot_reach_admin_routes(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('dashboard.admin'))
            ->assertRedirect(route('register.form'));
    }

    public function test_catalog_manager_gets_catalog_access_but_not_order_exports(): void
    {
        $user = User::factory()->admin()->create();
        $user->assignRole(Rbac::CATALOG_MANAGER);

        $this->actingAs($user)->get(route('dashboard.admin'))->assertOk();
        $this->actingAs($user)->get(route('product.list'))->assertOk();
        $this->actingAs($user)->get(route('inventory.export.csv'))->assertOk();
        $this->actingAs($user)->get(route('orders.export.csv'))->assertForbidden();
        $this->actingAs($user)->get(route('order.list'))->assertForbidden();
    }

    public function test_order_manager_gets_order_access_but_not_inventory_export(): void
    {
        $user = User::factory()->admin()->create();
        $user->assignRole(Rbac::ORDER_MANAGER);

        $this->actingAs($user)->get(route('dashboard.admin'))->assertOk();
        $this->actingAs($user)->get(route('order.list'))->assertOk();
        $this->actingAs($user)->get(route('orders.export.csv'))->assertOk();
        $this->actingAs($user)->get(route('inventory.export.csv'))->assertForbidden();
        $this->actingAs($user)->get(route('category.list'))->assertForbidden();
    }

    public function test_super_admin_passes_every_permission_check(): void
    {
        $user = User::factory()->admin()->create();
        $user->assignRole(Rbac::SUPER_ADMIN);

        $this->actingAs($user)->get(route('dashboard.admin'))->assertOk();
        $this->actingAs($user)->get(route('order.list'))->assertOk();
        $this->actingAs($user)->get(route('product.list'))->assertOk();
        $this->actingAs($user)->get(route('audit.log'))->assertOk();
        $this->assertTrue($user->can('staff.manage'));
    }

    public function test_dashboard_does_not_load_order_data_for_catalog_manager(): void
    {
        $user = User::factory()->admin()->create();
        $user->assignRole(Rbac::CATALOG_MANAGER);

        $this->actingAs($user)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertViewHas('orderCount', 0)
            ->assertViewHas('recentOrders', fn ($orders) => $orders->isEmpty());
    }

    public function test_explicit_permission_grant_grants_staff_access_without_a_role(): void
    {
        $user = User::factory()->admin()->create();
        $user->givePermissionTo('dashboard.view');

        $this->actingAs($user)
            ->get(route('dashboard.admin'))
            ->assertOk();
    }
}
