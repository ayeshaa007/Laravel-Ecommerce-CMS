<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\StaffRoleService;
use App\Support\Rbac;
use DomainException;
use Illuminate\Console\Command;

class ApplyRoleMap extends Command
{
    protected $signature = 'rbac:apply-role-map {file} {--dry-run} {--confirm}';

    protected $description = 'Apply an approved email-to-staff-role map';

    public function handle(StaffRoleService $service): int
    {
        if (! $this->option('dry-run') && ! $this->option('confirm')) {
            $this->warn('Re-run with --dry-run to preview or --confirm to apply.');

            return self::FAILURE;
        }

        $path = $this->argument('file');

        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->error("Could not open file: {$path}");

            return self::FAILURE;
        }

        $header = fgetcsv($handle);

        if ($header === false) {
            $this->error('CSV file is empty.');
            fclose($handle);

            return self::FAILURE;
        }

        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($value) => strtolower(trim((string) $value)), $header);

        $emailIndex = array_search('email', $header, true);
        $roleIndex = array_search('proposed_staff_role', $header, true);
        $approvedByIndex = array_search('approved_by', $header, true);
        $approvedAtIndex = array_search('approved_at', $header, true);

        if ($emailIndex === false || $roleIndex === false) {
            $this->error('CSV must contain email and proposed_staff_role columns.');
            fclose($handle);

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $errors = 0;
        $applied = 0;
        $pending = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $email = trim((string) ($row[$emailIndex] ?? ''));
            $role = trim((string) ($row[$roleIndex] ?? ''));
            $approvedBy = $approvedByIndex !== false ? trim((string) ($row[$approvedByIndex] ?? '')) : '';
            $approvedAt = $approvedAtIndex !== false ? trim((string) ($row[$approvedAtIndex] ?? '')) : '';

            if ($email === '' || $role === '' || strtoupper($role) === 'NONE') {
                continue;
            }

            if ($approvedBy === '' || $approvedAt === '') {
                if ($dryRun) {
                    $this->line("Awaiting approval: {$email} -> {$role}");
                    $pending++;
                    continue;
                }

                $this->error("Missing approval for {$email}.");
                $errors++;
                continue;
            }

            if (! in_array($role, Rbac::STAFF_ROLES, true)) {
                $this->error("Unknown role '{$role}' for {$email}.");
                $errors++;
                continue;
            }

            $user = User::where('email', $email)->first();

            if (! $user) {
                $this->error("User not found: {$email}");
                $errors++;
                continue;
            }

            if ($dryRun) {
                $this->line("[dry-run] {$email} (id {$user->id}, {$user->name}) -> {$role}");
                continue;
            }

            try {
                $service->assign($user, $role, null, 'cli:apply-role-map');
                $this->line("{$email} -> {$role}");
                $applied++;
            } catch (DomainException $e) {
                $this->error("{$email}: {$e->getMessage()}");
                $errors++;
            }
        }

        fclose($handle);

        $this->info($dryRun
            ? "Dry run complete. {$pending} row(s) awaiting approval."
            : "Applied {$applied} role assignment(s).");

        return $errors === 0 ? self::SUCCESS : self::FAILURE;
    }
}
