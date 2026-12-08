<?php

namespace Tests\Feature\Staff;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\StaffRoleService;
use App\Support\Rbac;
use DomainException;
use Tests\Feature\Rbac\RbacTestCase;

class StaffManagementTest extends RbacTestCase
{
    public function test_staff_listing_shows_only_admin_accounts_with_roles_and_status(): void
    {
        $actor = $this->superAdmin();
        $catalog = $this->adminWithRole(Rbac::CATALOG_MANAGER, ['name' => 'Catalog Person']);
        $unmapped = $this->makeAdmin(['name' => 'Unmapped Person']);
        $direct = $this->makeAdmin(['name' => 'Direct Person']);
        $direct->givePermissionTo('dashboard.view');

        $customer = User::factory()->create(['name' => 'Customer Person']);

        $response = $this->actingAs($actor)->get(route('staff.index'));

        $response->assertOk()
            ->assertSee('Staff Management')
            ->assertSee('Catalog Person')
            ->assertSee('Catalog Manager')
            ->assertSee('Unmapped Person')
            ->assertSee('Direct Person')
            ->assertSee('Direct access')
            ->assertDontSee('Customer Person')
            ->assertDontSee($customer->email);

        $response->assertViewHas('staff', function ($staff) use ($catalog, $unmapped, $direct, $customer) {
            $ids = $staff->getCollection()->pluck('id');

            return $ids->contains($catalog->id)
                && $ids->contains($unmapped->id)
                && $ids->contains($direct->id)
                && ! $ids->contains($customer->id);
        });
    }

    public function test_staff_listing_supports_search_and_role_filters(): void
    {
        $actor = $this->superAdmin();
        $catalog = $this->adminWithRole(Rbac::CATALOG_MANAGER, [
            'name' => 'Alice Catalog',
            'email' => 'alice.catalog@example.com',
        ]);
        $order = $this->adminWithRole(Rbac::ORDER_MANAGER, [
            'name' => 'Bob Orders',
            'email' => 'bob.orders@example.com',
        ]);
        $unmapped = $this->makeAdmin([
            'name' => 'Carol Unmapped',
            'email' => 'carol.unmapped@example.com',
        ]);

        $this->actingAs($actor)
            ->get(route('staff.index', ['search' => 'Alice']))
            ->assertOk()
            ->assertSee($catalog->name)
            ->assertDontSee($order->name)
            ->assertDontSee($unmapped->name);

        $this->actingAs($actor)
            ->get(route('staff.index', ['search' => 'bob.orders@example.com']))
            ->assertOk()
            ->assertSee($order->name)
            ->assertDontSee($catalog->name)
            ->assertDontSee($unmapped->name);

        $this->actingAs($actor)
            ->get(route('staff.index', ['role' => Rbac::CATALOG_MANAGER]))
            ->assertOk()
            ->assertSee($catalog->name)
            ->assertDontSee($order->name)
            ->assertDontSee($unmapped->name);

        $this->actingAs($actor)
            ->get(route('staff.index', ['role' => 'unmapped']))
            ->assertOk()
            ->assertSee($unmapped->name)
            ->assertDontSee($catalog->name)
            ->assertDontSee($order->name);
    }

    public function test_staff_listing_shows_an_empty_state_when_filters_match_nothing(): void
    {
        $actor = $this->superAdmin();

        $this->actingAs($actor)
            ->get(route('staff.index', ['search' => 'no-such-staff-member']))
            ->assertOk()
            ->assertSee('No administrator accounts found')
            ->assertSee('No staff match');
    }

    public function test_staff_routes_are_forbidden_without_staff_manage(): void
    {
        $catalog = $this->adminWithRole(Rbac::CATALOG_MANAGER);
        $order = $this->adminWithRole(Rbac::ORDER_MANAGER);
        $target = $this->adminWithRole(Rbac::CATALOG_MANAGER);

        foreach ([$catalog, $order] as $actor) {
            $this->actingAs($actor)->get(route('staff.index'))->assertForbidden();
            $this->actingAs($actor)->get(route('staff.show', $target->id))->assertForbidden();
            $this->actingAs($actor)
                ->post(route('staff.role.update', $target->id), ['role' => Rbac::ORDER_MANAGER])
                ->assertForbidden();
            $this->actingAs($actor)
                ->delete(route('staff.access.remove', $target->id))
                ->assertForbidden();
        }

        $this->assertTrue($target->fresh()->hasRole(Rbac::CATALOG_MANAGER));
        $this->assertFalse($target->fresh()->hasRole(Rbac::ORDER_MANAGER));
        $this->assertSame(0, AuditLog::where('action', 'staff.roles.synced')->count());
    }

    public function test_guest_is_redirected_to_login_from_staff_routes(): void
    {
        $this->get(route('staff.index'))->assertRedirect(route('login.form'));
        $this->get(route('staff.show', 1))->assertRedirect(route('login.form'));
    }

    public function test_unmapped_admin_can_be_assigned_a_catalog_manager_role(): void
    {
        $actor = $this->superAdmin();
        $target = $this->makeAdmin(['name' => 'New Staff']);

        $response = $this->actingAs($actor)
            ->post(route('staff.role.update', $target->id), ['role' => Rbac::CATALOG_MANAGER]);

        $response->assertRedirect(route('staff.show', $target->id))
            ->assertSessionHas('success');

        $this->assertTrue($target->fresh()->hasRole(Rbac::CATALOG_MANAGER));

        $log = AuditLog::where('action', 'staff.role.assigned')->latest('id')->firstOrFail();

        $this->assertSame($actor->id, $log->admin_id);
        $this->assertSame($target->id, $log->model_id);
        $this->assertSame('Unmapped', $log->new_values['old_role']);
        $this->assertSame('Catalog Manager', $log->new_values['new_role']);
        $this->assertSame('web:staff-management', $log->new_values['source']);
    }

    public function test_existing_staff_role_can_be_changed(): void
    {
        $actor = $this->superAdmin();
        $target = $this->adminWithRole(Rbac::CATALOG_MANAGER);

        $response = $this->actingAs($actor)
            ->post(route('staff.role.update', $target->id), ['role' => Rbac::ORDER_MANAGER]);

        $response->assertRedirect(route('staff.show', $target->id))
            ->assertSessionHas('success');

        $this->assertFalse($target->fresh()->hasRole(Rbac::CATALOG_MANAGER));
        $this->assertTrue($target->fresh()->hasRole(Rbac::ORDER_MANAGER));

        $log = AuditLog::where('action', 'staff.roles.synced')->latest('id')->firstOrFail();

        $this->assertSame($actor->id, $log->admin_id);
        $this->assertSame('Catalog Manager', $log->new_values['old_role']);
        $this->assertSame('Order Manager', $log->new_values['new_role']);
        $this->assertSame('web:staff-management', $log->new_values['source']);
    }

    public function test_staff_access_can_be_removed(): void
    {
        $actor = $this->superAdmin();
        $target = $this->adminWithRole(Rbac::ORDER_MANAGER);

        $response = $this->actingAs($actor)
            ->delete(route('staff.access.remove', $target->id));

        $response->assertRedirect(route('staff.show', $target->id))
            ->assertSessionHas('success');

        $this->assertCount(0, $target->fresh()->roles);

        $log = AuditLog::where('action', 'staff.roles.synced')->latest('id')->firstOrFail();

        $this->assertSame($actor->id, $log->admin_id);
        $this->assertSame('Order Manager', $log->new_values['old_role']);
        $this->assertSame('Unmapped', $log->new_values['new_role']);
        $this->assertSame('web:staff-management', $log->new_values['source']);
    }

    public function test_customer_accounts_cannot_be_viewed_or_assigned_staff_roles(): void
    {
        $actor = $this->superAdmin();
        $customer = User::factory()->create(['name' => 'Customer Target']);

        $this->actingAs($actor)
            ->post(route('staff.role.update', $customer->id), ['role' => Rbac::CATALOG_MANAGER])
            ->assertNotFound();

        $this->actingAs($actor)
            ->get(route('staff.show', $customer->id))
            ->assertNotFound();

        $this->actingAs($actor)
            ->delete(route('staff.access.remove', $customer->id))
            ->assertNotFound();

        $this->assertCount(0, $customer->fresh()->roles);
        $this->assertSame(0, AuditLog::where('model_id', $customer->id)->count());
    }

    public function test_service_rejects_customer_targets_even_when_called_directly(): void
    {
        $customer = User::factory()->create();

        $this->expectException(DomainException::class);

        app(StaffRoleService::class)->assign($customer, Rbac::CATALOG_MANAGER);
    }

    public function test_invalid_roles_and_super_admin_grants_are_rejected_by_the_web_form(): void
    {
        $actor = $this->superAdmin();
        $target = $this->makeAdmin();

        foreach ([Rbac::SUPER_ADMIN, 'Hacker', ''] as $role) {
            $this->from(route('staff.show', $target->id))
                ->actingAs($actor)
                ->post(route('staff.role.update', $target->id), ['role' => $role])
                ->assertSessionHasErrors('role');
        }

        $this->assertCount(0, $target->fresh()->roles);
        $this->assertSame(0, AuditLog::where('action', 'staff.role.assigned')->count());
    }

    public function test_administrator_cannot_change_or_remove_their_own_role(): void
    {
        $actor = $this->superAdmin();
        $this->superAdmin();

        $this->from(route('staff.show', $actor->id))
            ->actingAs($actor)
            ->post(route('staff.role.update', $actor->id), ['role' => Rbac::CATALOG_MANAGER])
            ->assertSessionHas('error');

        $this->assertTrue($actor->fresh()->hasRole(Rbac::SUPER_ADMIN));

        $this->from(route('staff.show', $actor->id))
            ->actingAs($actor)
            ->delete(route('staff.access.remove', $actor->id))
            ->assertSessionHas('error');

        $this->assertTrue($actor->fresh()->hasRole(Rbac::SUPER_ADMIN));
        $this->assertSame(0, AuditLog::where('action', 'staff.roles.synced')->count());
    }

    public function test_last_super_admin_cannot_be_removed_by_another_administrator(): void
    {
        $actor = $this->adminWithRole(Rbac::CATALOG_MANAGER);
        $actor->givePermissionTo('staff.manage');

        $last = $this->superAdmin();

        $this->from(route('staff.show', $last->id))
            ->actingAs($actor)
            ->delete(route('staff.access.remove', $last->id))
            ->assertRedirect(route('staff.show', $last->id))
            ->assertSessionHas('error');

        $this->assertTrue($last->fresh()->hasRole(Rbac::SUPER_ADMIN));
        $this->assertTrue($actor->fresh()->can('staff.manage'));
    }

    public function test_staff_details_show_role_history_and_distinguish_cli_from_web(): void
    {
        $actor = $this->superAdmin(['name' => 'Owner Admin']);
        $target = $this->makeAdmin([
            'name' => 'History Person',
            'email' => 'history@example.com',
        ]);

        app(StaffRoleService::class)->assign(
            $target,
            Rbac::CATALOG_MANAGER,
            null,
            'cli:apply-role-map'
        );

        $this->actingAs($actor)
            ->post(route('staff.role.update', $target->id), ['role' => Rbac::ORDER_MANAGER])
            ->assertRedirect(route('staff.show', $target->id));

        $response = $this->actingAs($actor)->get(route('staff.show', $target->id));

        $response->assertOk()
            ->assertSee($target->name)
            ->assertSee($target->email)
            ->assertSee('Role change history')
            ->assertSee('Assigned')
            ->assertSee('Changed')
            ->assertSee('cli:apply-role-map')
            ->assertSee('web:staff-management')
            ->assertSee('Owner Admin')
            ->assertSee('CLI')
            ->assertSee('Web');

        $response->assertViewHas('roleHistory', fn ($history) => $history->count() === 2);
    }

    public function test_staff_details_show_empty_history_states_for_a_new_admin(): void
    {
        $actor = $this->superAdmin();
        $target = $this->makeAdmin();

        $this->actingAs($actor)
            ->get(route('staff.show', $target->id))
            ->assertOk()
            ->assertSee('Assign role')
            ->assertSee('No role changes yet')
            ->assertSee('No other audit events');
    }

    public function test_staff_details_include_csrf_and_confirmation_controls(): void
    {
        $actor = $this->superAdmin();
        $target = $this->adminWithRole(Rbac::CATALOG_MANAGER);

        $this->actingAs($actor)
            ->get(route('staff.show', $target->id))
            ->assertOk()
            ->assertSee('_token', false)
            ->assertSee('return confirm(', false)
            ->assertSee('Update role')
            ->assertSee('Remove access');
    }

    public function test_removing_a_role_keeps_direct_permissions_and_warns(): void
    {
        $actor = $this->superAdmin();
        $target = $this->adminWithRole(Rbac::ORDER_MANAGER);
        $target->givePermissionTo('dashboard.view');

        $this->actingAs($actor)
            ->delete(route('staff.access.remove', $target->id))
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'individually granted permissions'));

        $this->assertCount(0, $target->fresh()->roles);
        $this->assertTrue($target->fresh()->hasDirectPermission('dashboard.view'));
    }

    public function test_staff_navigation_is_hidden_from_unauthorized_roles(): void
    {
        $super = $this->superAdmin();
        $catalog = $this->adminWithRole(Rbac::CATALOG_MANAGER);
        $order = $this->adminWithRole(Rbac::ORDER_MANAGER);
        $unmapped = $this->makeAdmin();

        $this->actingAs($super)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertSee('/admin/staff');

        $this->actingAs($catalog)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertDontSee('/admin/staff');

        $this->actingAs($order)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertDontSee('/admin/staff');

        $this->actingAs($unmapped)
            ->get(route('dashboard.admin'))
            ->assertRedirect(route('admin.pending-access'));
    }

    public function test_staff_listing_paginates_large_admin_sets(): void
    {
        $actor = $this->superAdmin(['name' => 'Aaaa Owner']);

        foreach (range(1, 16) as $i) {
            $this->makeAdmin([
                'name' => sprintf('Staff %02d', $i),
                'email' => "staff{$i}@example.com",
            ]);
        }

        $this->actingAs($actor)
            ->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Next')
            ->assertViewHas('staff', function ($staff) {
                return $staff->total() === 17
                    && $staff->count() === 15
                    && $staff->hasPages();
            });

        $this->actingAs($actor)
            ->get(route('staff.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('staff', fn ($staff) => $staff->count() === 2);
    }

    public function test_last_super_admin_cannot_be_demoted_through_role_change(): void
    {
        $owner = $this->superAdmin(['name' => 'Owner']);
        $actor = $this->adminWithRole(Rbac::CATALOG_MANAGER);
        $actor->givePermissionTo('staff.manage');

        $this->from(route('staff.show', $owner->id))
            ->actingAs($actor)
            ->post(route('staff.role.update', $owner->id), ['role' => Rbac::ORDER_MANAGER])
            ->assertRedirect(route('staff.show', $owner->id))
            ->assertSessionHas('error');

        $this->assertTrue($owner->fresh()->hasRole(Rbac::SUPER_ADMIN));
        $this->assertFalse($owner->fresh()->hasRole(Rbac::ORDER_MANAGER));
    }

    public function test_a_super_admin_can_be_demoted_when_another_super_admin_exists(): void
    {
        $actor = $this->superAdmin(['name' => 'Actor']);
        $target = $this->superAdmin(['name' => 'Target']);

        $this->actingAs($actor)
            ->post(route('staff.role.update', $target->id), ['role' => Rbac::CATALOG_MANAGER])
            ->assertRedirect(route('staff.show', $target->id))
            ->assertSessionHas('success');

        $this->assertFalse($target->fresh()->hasRole(Rbac::SUPER_ADMIN));
        $this->assertTrue($target->fresh()->hasRole(Rbac::CATALOG_MANAGER));
    }

    private function makeAdmin(array $attributes = []): User
    {
        return User::factory()->admin()->create($attributes);
    }

    private function adminWithRole(string $role, array $attributes = []): User
    {
        $user = $this->makeAdmin($attributes);
        $user->assignRole($role);

        return $user;
    }

    private function superAdmin(array $attributes = []): User
    {
        return $this->adminWithRole(Rbac::SUPER_ADMIN, $attributes);
    }
}
