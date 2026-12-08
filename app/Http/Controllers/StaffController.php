<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\StaffRoleService;
use App\Support\Rbac;
use App\Support\SuperAdminGuard;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    /**
     * Admin accounts only. Customers are never listed or addressable here.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', Rule::in(array_merge(['all', 'unmapped'], Rbac::STAFF_ROLES))],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $roleFilter = $filters['role'] ?? 'all';

        $staff = User::query()
            ->where('role', 'admin')
            ->with(['roles', 'permissions'])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . $search . '%';

                $query->where(function ($query) use ($like) {
                    $query->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->when($roleFilter === 'unmapped', function ($query) {
                $query->whereDoesntHave('roles');
            })
            ->when(in_array($roleFilter, Rbac::STAFF_ROLES, true), function ($query) use ($roleFilter) {
                $query->whereHas('roles', function ($query) use ($roleFilter) {
                    $query->where('name', $roleFilter)
                        ->where('guard_name', 'web');
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $totalAdmins = User::where('role', 'admin')->count();
        $mappedAdmins = User::where('role', 'admin')->whereHas('roles')->count();

        $stats = [
            'total' => $totalAdmins,
            'mapped' => $mappedAdmins,
            'unmapped' => $totalAdmins - $mappedAdmins,
            'super_admins' => User::where('role', 'admin')
                ->whereHas('roles', fn ($query) => $query->where('name', Rbac::SUPER_ADMIN))
                ->count(),
        ];

        return view('admin.staff.index', [
            'staff' => $staff,
            'stats' => $stats,
            'roleFilter' => $roleFilter,
            'search' => $search,
            'availableRoles' => Rbac::STAFF_ROLES,
            'currentUserId' => $request->user()->id,
        ]);
    }

    public function show(Request $request, int $id)
    {
        $staff = User::query()
            ->where('role', 'admin')
            ->with(['roles', 'permissions'])
            ->findOrFail($id);

        $currentRoles = $this->canonicalRoles($staff);

        $roleHistory = AuditLog::query()
            ->where('model_type', User::class)
            ->where('model_id', $staff->id)
            ->where(function ($query) {
                $query->where('action', 'like', 'staff.role.%')
                    ->orWhere('action', 'like', 'staff.roles.%');
            })
            ->with('admin')
            ->latest('id')
            ->limit(50)
            ->get();

        $accountAudit = AuditLog::query()
            ->where('model_type', User::class)
            ->where('model_id', $staff->id)
            ->where('action', 'not like', 'staff.role.%')
            ->where('action', 'not like', 'staff.roles.%')
            ->with('admin')
            ->latest('id')
            ->limit(25)
            ->get();

        $isSelf = $request->user()->is($staff);
        $isLastSuperAdmin = SuperAdminGuard::isLast($staff);

        $selectedRole = count($currentRoles) === 1
            && in_array($currentRoles[0], [Rbac::CATALOG_MANAGER, Rbac::ORDER_MANAGER], true)
                ? $currentRoles[0]
                : null;

        return view('admin.staff.show', [
            'staff' => $staff,
            'currentRoles' => $currentRoles,
            'directPermissions' => $staff->permissions->pluck('name')->sort()->values(),
            'roleHistory' => $roleHistory,
            'accountAudit' => $accountAudit,
            'availableRoles' => [Rbac::CATALOG_MANAGER, Rbac::ORDER_MANAGER],
            'selectedRole' => $selectedRole,
            'isSelf' => $isSelf,
            'isLastSuperAdmin' => $isLastSuperAdmin,
            'canManage' => ! $isSelf && ! $isLastSuperAdmin,
        ]);
    }

    public function updateRole(Request $request, int $id, StaffRoleService $service)
    {
        $data = $request->validate([
            'role' => [
                'required',
                'string',
                Rule::in([Rbac::CATALOG_MANAGER, Rbac::ORDER_MANAGER]),
            ],
        ]);

        $target = User::query()
            ->where('role', 'admin')
            ->findOrFail($id);

        $actor = $request->user();

        if ($actor->is($target)) {
            return back()->with(
                'error',
                'You cannot change your own staff role. Ask another administrator to make this change.'
            );
        }

        $role = $data['role'];
        $currentRoles = $this->canonicalRoles($target);

        if ($currentRoles === [$role]) {
            return redirect()
                ->route('staff.show', $target->id)
                ->with('success', "{$target->name} already holds the {$role} role.");
        }

        try {
            if ($currentRoles === []) {
                $service->assign($target, $role, $actor, 'web:staff-management');
            } else {
                $service->sync($target, [$role], $actor, 'web:staff-management');
            }
        } catch (DomainException $e) {
            return redirect()
                ->route('staff.show', $target->id)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('staff.show', $target->id)
            ->with('success', "{$role} role assigned to {$target->name}.");
    }

    public function removeAccess(Request $request, int $id, StaffRoleService $service)
    {
        $target = User::query()
            ->where('role', 'admin')
            ->findOrFail($id);

        $actor = $request->user();

        if ($actor->is($target)) {
            return back()->with(
                'error',
                'You cannot remove your own staff access. Ask another administrator to make this change.'
            );
        }

        if ($this->canonicalRoles($target) === []) {
            return redirect()
                ->route('staff.show', $target->id)
                ->with('error', 'This account does not have a staff role to remove.');
        }

        try {
            $service->sync($target, [], $actor, 'web:staff-management');
        } catch (DomainException $e) {
            return redirect()
                ->route('staff.show', $target->id)
                ->with('error', $e->getMessage());
        }

        $message = "Staff access removed from {$target->name}.";

        if ($target->fresh()?->permissions()->exists()) {
            $message .= ' This account still holds individually granted permissions and retains limited access.';
        }

        return redirect()
            ->route('staff.show', $target->id)
            ->with('success', $message);
    }

    /**
     * @return array<int, string>
     */
    private function canonicalRoles(User $user): array
    {
        $names = $user->getRoleNames()->all();

        return array_values(array_filter(
            Rbac::STAFF_ROLES,
            fn (string $role) => in_array($role, $names, true)
        ));
    }
}
