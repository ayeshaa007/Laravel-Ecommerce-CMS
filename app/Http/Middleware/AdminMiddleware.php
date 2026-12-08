<?php

namespace App\Http\Middleware;

use App\Support\Rbac;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Admin routes are limited to staff accounts. An admin account that has
     * not been approved for a staff role (and holds no explicit permission)
     * is sent to a no-data pending-access page instead of being allowed in.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login.form');
        }

        if ($user->role !== 'admin') {
            return redirect()
                ->route('register.form')
                ->with('Error', 'Unauthorized access!');
        }

        if (! Rbac::hasAccess($user)) {
            return redirect()->route('admin.pending-access');
        }

        return $next($request);
    }
}
