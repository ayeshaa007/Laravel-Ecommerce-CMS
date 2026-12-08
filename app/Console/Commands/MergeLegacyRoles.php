<?php

namespace App\Console\Commands;

use App\Services\StaffRoleService;
use DomainException;
use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;

class MergeLegacyRoles extends Command
{
    protected $signature = 'rbac:merge-legacy-roles {--dry-run} {--confirm} {--delete-old}';

    protected $description = 'Move users from legacy role names to the approved roles';

    public function handle(StaffRoleService $service): int
    {
        if (! $this->option('dry-run') && ! $this->option('confirm')) {
            $this->warn('Re-run with --dry-run to preview or --confirm to apply.');

            return self::FAILURE;
        }

        $map = config('rbac.legacy_roles', []);
        $errors = 0;
        $moved = 0;

        foreach ($map as $oldName => $newName) {
            $old = Role::where('name', $oldName)->where('guard_name', 'web')->first();

            if (! $old) {
                $this->line("Legacy role not found: {$oldName}");
                continue;
            }

            $users = $old->users()->get();
            $this->line("{$oldName}: {$users->count()} user(s) -> {$newName}");

            foreach ($users as $user) {
                if ($this->option('dry-run')) {
                    $this->line("[dry-run] {$user->email} -> {$newName}");
                    continue;
                }

                try {
                    $service->replaceLegacyRole($user, $oldName, $newName, null, 'cli:merge-legacy-roles');
                    $moved++;
                } catch (DomainException $e) {
                    $this->error("{$user->email}: {$e->getMessage()}");
                    $errors++;
                }
            }

            if (! $this->option('dry-run')
                && $this->option('delete-old')
                && $old->users()->count() === 0) {
                $old->delete();
                $this->line("Deleted legacy role: {$oldName}");
            }
        }

        $this->info($this->option('dry-run') ? 'Dry run complete.' : "Moved {$moved} user(s).");

        return $errors === 0 ? self::SUCCESS : self::FAILURE;
    }
}
