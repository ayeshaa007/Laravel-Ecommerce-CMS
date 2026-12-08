<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\StaffRoleService;
use App\Support\Rbac;
use DomainException;
use Illuminate\Console\Command;

class GrantSuperAdmin extends Command
{
    protected $signature = 'rbac:grant-super-admin {email} {--confirm}';

    protected $description = 'Grant the Super Admin role to an existing admin account';

    public function handle(StaffRoleService $service): int
    {
        if (! $this->option('confirm')) {
            $this->warn('Re-run with --confirm to grant Super Admin.');

            return self::FAILURE;
        }

        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('User not found.');

            return self::FAILURE;
        }

        try {
            $service->assign($user, Rbac::SUPER_ADMIN, null, 'cli:grant-super-admin');
        } catch (DomainException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Super Admin granted to {$user->email}.");

        return self::SUCCESS;
    }
}
