<?php

namespace Tests\Unit\Rbac;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class RoleMutationGuardTest extends TestCase
{
    public function test_user_role_mutations_only_happen_in_staff_role_service(): void
    {
        $allowed = [
            str_replace('\\', '/', app_path('Services/StaffRoleService.php')),
            str_replace('\\', '/', database_path('seeders/RbacSeeder.php')),
        ];

        $violations = [];

        foreach (File::allFiles(app_path()) as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            $contents = File::get($file->getPathname());

            foreach (['assignRole(', 'removeRole(', 'syncRoles(', 'givePermissionTo(', 'syncPermissions('] as $method) {
                if (str_contains($contents, '->' . $method) && ! in_array($path, $allowed, true)) {
                    $violations[] = $path . ' -> ' . $method;
                }
            }
        }

        $this->assertSame([], $violations);
    }
}
