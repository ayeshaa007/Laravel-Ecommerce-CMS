<?php

namespace Tests\Feature\Rbac;

use App\Models\User;
use App\Support\Rbac;

class RoleMapTest extends RbacTestCase
{
    public function test_dry_run_does_not_assign_roles(): void
    {
        $user = User::factory()->admin()->create(['email' => 'manager@example.com']);
        $path = $this->writeMap([
            ['manager@example.com', Rbac::CATALOG_MANAGER, 'owner', '2026-11-28'],
        ]);

        $this->artisan('rbac:apply-role-map', [
            'file' => $path,
            '--dry-run' => true,
        ])->assertSuccessful();

        $this->assertSame(0, $user->fresh()->roles()->count());

        @unlink($path);
    }

    public function test_dry_run_reports_rows_awaiting_approval_without_writing(): void
    {
        $user = User::factory()->admin()->create(['email' => 'manager@example.com']);
        $path = $this->writeMap([
            ['manager@example.com', Rbac::CATALOG_MANAGER, '', ''],
        ]);

        $this->artisan('rbac:apply-role-map', [
            'file' => $path,
            '--dry-run' => true,
        ])
            ->expectsOutputToContain('Awaiting approval: manager@example.com -> Catalog Manager')
            ->assertSuccessful();

        $this->assertSame(0, $user->fresh()->roles()->count());

        @unlink($path);
    }

    public function test_confirmed_map_assigns_the_approved_role(): void
    {
        $user = User::factory()->admin()->create(['email' => 'manager@example.com']);
        $path = $this->writeMap([
            ['manager@example.com', Rbac::CATALOG_MANAGER, 'owner', '2026-11-28'],
        ]);

        $this->artisan('rbac:apply-role-map', [
            'file' => $path,
            '--confirm' => true,
        ])->assertSuccessful();

        $this->assertTrue($user->fresh()->hasRole(Rbac::CATALOG_MANAGER));

        @unlink($path);
    }

    public function test_missing_approval_is_rejected(): void
    {
        $user = User::factory()->admin()->create(['email' => 'manager@example.com']);
        $path = $this->writeMap([
            ['manager@example.com', Rbac::CATALOG_MANAGER, '', ''],
        ]);

        $this->artisan('rbac:apply-role-map', [
            'file' => $path,
            '--confirm' => true,
        ])->assertExitCode(1);

        $this->assertSame(0, $user->fresh()->roles()->count());

        @unlink($path);
    }

    private function writeMap(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'rbac_map_');
        $handle = fopen($path, 'w');

        fputcsv($handle, ['email', 'proposed_staff_role', 'approved_by', 'approved_at']);

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        fclose($handle);

        return $path;
    }
}
