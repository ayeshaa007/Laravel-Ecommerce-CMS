<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Rbac;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // Super Admin passes every permission check without holding
        // each permission explicitly. The null guard keeps the callback
        // safe for unauthenticated and non-User gate checks.
        Gate::before(function (?User $user, string $ability) {
            if (! $user instanceof User) {
                return null;
            }

            return $user->hasRole(Rbac::SUPER_ADMIN) ? true : null;
        });
    }
}
