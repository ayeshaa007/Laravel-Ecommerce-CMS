<?php

namespace App\Console\Commands;

use App\Support\Rbac;
use App\Support\RbacInspector;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RbacHealthCheck extends Command
{
    protected $signature = 'rbac:health-check';

    protected $description = 'Verify RBAC definitions, matrix integrity, and Super Admin coverage';

    public function handle(): int
    {
        $this->info('RBAC health check');

        $missingTables = RbacInspector::missingTables();

        if ($missingTables !== []) {
            foreach ($missingTables as $table) {
                $this->error("Missing table: {$table}");
            }

            return self::FAILURE;
        }

        $permissions = Permission::where('guard_name', 'web')->count();
        $expected = count(Rbac::PERMISSIONS);

        $this->line("Permissions: {$permissions} (expected at least {$expected})");

        foreach (Rbac::STAFF_ROLES as $roleName) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            $count = $role ? $role->users()->count() : 0;

            $this->line("Role {$roleName}: " . ($role ? 'exists' : 'MISSING') . ", users={$count}");
        }

        $superAdmins = RbacInspector::superAdminCount();
        $unmapped = RbacInspector::unmappedAdminCount();

        $this->line("Super Admins: {$superAdmins}");
        $this->line("Unmapped admins: {$unmapped}");

        $failures = [];

        if (! RbacInspector::auditTableExists()) {
            $failures[] = 'Missing table: audit_logs. Staff role changes cannot be audited.';
        }

        $missingPermissions = RbacInspector::missingPermissions();

        if ($missingPermissions->isNotEmpty()) {
            $failures[] = 'Missing permissions: ' . $missingPermissions->implode(', ');
        }

        foreach (RbacInspector::roleDrift() as $role => $delta) {
            $parts = [];

            if ($delta['missing'] !== []) {
                $parts[] = 'missing ' . implode(', ', $delta['missing']);
            }

            if ($delta['extra'] !== []) {
                $parts[] = 'extra ' . implode(', ', $delta['extra']);
            }

            $failures[] = "Role {$role} matrix drift: " . implode('; ', $parts);
        }

        if ($superAdmins === 0) {
            $failures[] = 'No Super Admin exists. Grant one with rbac:grant-super-admin before enforcing strict access.';
        }

        foreach ($failures as $failure) {
            $this->error($failure);
        }

        if ($failures !== []) {
            $this->error('RBAC health check failed.');

            return self::FAILURE;
        }

        $this->info('RBAC health check passed.');

        return self::SUCCESS;
    }
}
