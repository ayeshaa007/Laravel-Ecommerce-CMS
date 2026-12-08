<?php

namespace App\Console\Commands;

use App\Support\RbacInspector;
use Illuminate\Console\Command;

class RbacPreflight extends Command
{
    protected $signature = 'rbac:preflight {--require-super-admin}';

    protected $description = 'Read-only readiness check before enabling strict RBAC enforcement';

    public function handle(): int
    {
        $this->info('RBAC preflight');

        $missingTables = RbacInspector::missingTables();

        if ($missingTables !== []) {
            foreach ($missingTables as $table) {
                $this->error("Missing table: {$table}");
            }

            $this->error('Run the Spatie permission migration before continuing.');

            return self::FAILURE;
        }

        $failures = [];
        $warnings = [];

        if (! RbacInspector::auditTableExists()) {
            $failures[] = 'Missing table: audit_logs. Staff role changes cannot be audited.';
        }

        $missingPermissions = RbacInspector::missingPermissions();

        if ($missingPermissions->isNotEmpty()) {
            $failures[] = 'Missing permissions: ' . $missingPermissions->implode(', ');
        }

        $missingRoles = RbacInspector::missingRoles();

        if ($missingRoles !== []) {
            $failures[] = 'Missing roles: ' . implode(', ', $missingRoles);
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

        $superAdmins = RbacInspector::superAdminCount();
        $this->line("Super Admins: {$superAdmins}");

        if ($superAdmins === 0) {
            $message = 'No Super Admin exists. Run rbac:grant-super-admin before enforcing strict access.';

            if ($this->option('require-super-admin')) {
                $failures[] = $message;
            } else {
                $warnings[] = $message;
            }
        }

        $unmapped = RbacInspector::unmappedAdminCount();
        $this->line("Unmapped admin accounts: {$unmapped}");

        if ($unmapped > 0) {
            $warnings[] = "{$unmapped} admin account(s) have no staff role and will see the pending-access page.";
        }

        $userRoles = RbacInspector::distinctUserRoles();
        $this->line('users.role values: ' . ($userRoles->isEmpty() ? '(none)' : $userRoles->implode(', ')));

        $unknownUserRoles = $userRoles
            ->reject(fn (string $role) => in_array($role, ['admin', 'user'], true))
            ->values();

        if ($unknownUserRoles->isNotEmpty()) {
            $warnings[] = 'Unexpected users.role values: ' . $unknownUserRoles->implode(', ');
        }

        foreach ($warnings as $warning) {
            $this->warn($warning);
        }

        foreach ($failures as $failure) {
            $this->error($failure);
        }

        if ($failures !== []) {
            $this->error('RBAC preflight failed.');

            return self::FAILURE;
        }

        $this->info('RBAC preflight passed.');

        return self::SUCCESS;
    }
}
