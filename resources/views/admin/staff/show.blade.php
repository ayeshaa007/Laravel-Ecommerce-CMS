@extends('layouts.adminLayout')

@section('title', $staff->name . ' · Staff')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}">
@endpush

@section('content')
<div class="staff-page">

    <div class="page-head">
        <div>
            <a href="{{ route('staff.index') }}" class="staff-back">
                <span aria-hidden="true">←</span> Back to staff
            </a>
            <span class="eyebrow">Staff account</span>
            <h1>{{ $staff->name }}</h1>
            <p>{{ $staff->email }}</p>
        </div>

        <div class="staff-head-actions">
            @if ($currentRoles !== [])
                <span class="badge badge--success">Active staff</span>
            @elseif ($directPermissions->isNotEmpty())
                <span class="badge badge--info">Direct access</span>
            @else
                <span class="badge badge--warning">Pending access</span>
            @endif

            @can('audit.view')
                <a href="{{ route('audit.log') }}" class="btn btn-outline">Audit log</a>
            @endcan
        </div>
    </div>

    <div class="staff-detail-grid">
        <section class="panel staff-profile" aria-labelledby="staff-profile-title">
            <div class="staff-profile-head">
                <span class="staff-avatar staff-avatar--lg" aria-hidden="true">
                    {{ strtoupper(substr($staff->name, 0, 1)) }}
                </span>
                <div>
                    <h2 id="staff-profile-title">{{ $staff->name }}</h2>
                    <span>Administrator #{{ $staff->id }}</span>
                </div>
            </div>

            <dl class="staff-facts">
                <div>
                    <dt>Email</dt>
                    <dd>{{ $staff->email }}</dd>
                </div>
                <div>
                    <dt>Account type</dt>
                    <dd>Administrator</dd>
                </div>
                <div>
                    <dt>Email verification</dt>
                    <dd>
                        @if ($staff->email_verified_at)
                            <span class="badge badge--success">Verified</span>
                        @else
                            <span class="badge badge--warning">Not verified</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Staff role</dt>
                    <dd>
                        <div class="staff-role-list">
                            @forelse ($currentRoles as $role)
                                <span class="badge {{ $role === \App\Support\Rbac::SUPER_ADMIN ? 'badge--purple' : ($role === \App\Support\Rbac::CATALOG_MANAGER ? 'badge--info' : 'badge--success') }}">
                                    {{ $role }}
                                </span>
                            @empty
                                <span class="badge badge--warning">Unmapped</span>
                            @endforelse
                        </div>
                    </dd>
                </div>
                <div>
                    <dt>Created</dt>
                    <dd>{{ $staff->created_at?->format('d M Y, H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Last updated</dt>
                    <dd>{{ $staff->updated_at?->format('d M Y, H:i') ?? '—' }}</dd>
                </div>
            </dl>

            @if ($directPermissions->isNotEmpty())
                <div class="staff-note staff-note--warning">
                    <strong>Individually granted permissions</strong>
                    <p>
                        This account holds permissions outside its staff role. Removing the
                        staff role will not revoke these grants.
                    </p>
                    <div class="staff-permission-list">
                        @foreach ($directPermissions as $permission)
                            <span class="badge badge--warning">{{ $permission }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <section class="panel staff-management" aria-labelledby="staff-management-title">
            <div class="panel-head">
                <h2 id="staff-management-title">Role management</h2>
                <p>All role changes are recorded in the audit log.</p>
            </div>

            @if ($isSelf)
                <div class="staff-note">
                    <strong>This is your own account</strong>
                    <p>
                        You cannot change your own staff role or remove your own access.
                        Ask another administrator to make this change.
                    </p>
                </div>
            @elseif ($isLastSuperAdmin)
                <div class="staff-note staff-note--warning">
                    <strong>Last Super Admin</strong>
                    <p>
                        This is the only Super Admin account. It cannot be demoted or have
                        its staff access removed.
                    </p>
                </div>
            @else
                <form
                    method="POST"
                    action="{{ route('staff.role.update', $staff->id) }}"
                    class="staff-role-form"
                    onsubmit="return confirm('Change this staff member role? Their access will update immediately.')"
                >
                    @csrf

                    <div class="staff-field">
                        <label for="staff-role">
                            {{ $currentRoles === [] ? 'Assign a staff role' : 'Change staff role' }}
                        </label>
                        <select id="staff-role" name="role" required>
                            <option value="" disabled @selected($selectedRole === null)>
                                Select a role...
                            </option>
                            @foreach ($availableRoles as $role)
                                <option value="{{ $role }}" @selected($selectedRole === $role)>
                                    {{ $role }}
                                </option>
                            @endforeach
                        </select>
                        @error('role')
                            <span class="staff-field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    @if (in_array(\App\Support\Rbac::SUPER_ADMIN, $currentRoles, true))
                        <p class="staff-hint">
                            This account is a Super Admin. Selecting a role below replaces
                            Super Admin with the selected staff role.
                        </p>
                    @endif

                    <button type="submit" class="btn btn-primary">
                        {{ $currentRoles === [] ? 'Assign role' : 'Update role' }}
                    </button>
                </form>

                @if ($currentRoles !== [])
                    <div class="staff-danger-zone">
                        <div>
                            <strong>Remove staff access</strong>
                            <p>
                                The account stays active, but loses its staff role and is sent
                                to the pending-access page unless it holds direct permissions.
                            </p>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('staff.access.remove', $staff->id) }}"
                            onsubmit="return confirm('Remove all staff access from this account? They will be sent to the pending-access page unless they hold direct permissions.')"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn staff-btn-danger">Remove access</button>
                        </form>
                    </div>
                @endif
            @endif
        </section>
    </div>

    <section class="panel staff-history" aria-labelledby="staff-history-title">
        <div class="panel-head">
            <h2 id="staff-history-title">Role change history</h2>
            <p>Who changed this account’s staff role, when, and from where.</p>
        </div>

        <div class="staff-table-wrap">
            <table class="table-admin staff-history-table">
                <thead>
                    <tr>
                        <th scope="col">When</th>
                        <th scope="col">Change</th>
                        <th scope="col">Action</th>
                        <th scope="col">Actor</th>
                        <th scope="col">Source</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roleHistory as $log)
                        @php
                            $values = $log->new_values ?? [];
                            $oldRole = $values['old_role'] ?? null;
                            $newRole = $values['new_role'] ?? ($values['role'] ?? null);
                            $source = $values['source'] ?? '—';
                            $isCli = str_starts_with((string) $source, 'cli');
                            $actionLabel = match ($log->action) {
                                'staff.role.assigned' => 'Assigned',
                                'staff.role.removed' => 'Removed',
                                'staff.roles.synced' => 'Changed',
                                'staff.role.migrated' => 'Migrated',
                                default => \Illuminate\Support\Str::headline(\Illuminate\Support\Str::after($log->action, 'staff.')),
                            };
                        @endphp

                        <tr>
                            <td class="num">{{ $log->created_at?->format('d M Y, H:i') ?? '—' }}</td>
                            <td>
                                <div class="staff-role-change">
                                    <span class="staff-role-old">{{ $oldRole ?? '—' }}</span>
                                    <span aria-hidden="true">→</span>
                                    <span class="staff-role-new">{{ $newRole ?? '—' }}</span>
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $log->action === 'staff.role.removed' ? 'badge--danger' : ($log->action === 'staff.roles.synced' ? 'badge--info' : 'badge--success') }}">
                                    {{ $actionLabel }}
                                </span>
                            </td>
                            <td>{{ $log->admin?->name ?? 'System' }}</td>
                            <td>
                                <div class="staff-source">
                                    <span class="badge {{ $isCli ? 'badge--purple' : 'badge--info' }}">
                                        {{ $isCli ? 'CLI' : 'Web' }}
                                    </span>
                                    <code>{{ $source }}</code>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="staff-empty staff-empty--compact">
                                    <span class="staff-empty-icon">
                                        <x-icon name="shield" :size="26" />
                                    </span>
                                    <h3>No role changes yet</h3>
                                    <p>Role assignments and removals for this account will appear here.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel staff-history" aria-labelledby="staff-audit-title">
        <div class="panel-head">
            <h2 id="staff-audit-title">Account audit events</h2>
            <p>Other audited activity recorded against this account.</p>
        </div>

        <div class="staff-table-wrap">
            <table class="table-admin staff-history-table">
                <thead>
                    <tr>
                        <th scope="col">When</th>
                        <th scope="col">Action</th>
                        <th scope="col">Actor</th>
                        <th scope="col">Changes</th>
                        <th scope="col">IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accountAudit as $log)
                        @php
                            $old = $log->old_values ?? [];
                            $new = $log->new_values ?? [];
                            $keys = array_slice(array_keys($new ?: $old), 0, 4);
                        @endphp

                        <tr>
                            <td class="num">{{ $log->created_at?->format('d M Y, H:i') ?? '—' }}</td>
                            <td>
                                <span class="badge badge--info">{{ $log->action }}</span>
                            </td>
                            <td>{{ $log->admin?->name ?? 'System' }}</td>
                            <td>
                                @forelse ($keys as $key)
                                    <div class="audit-diff">
                                        <strong>{{ $key }}</strong>:
                                        @if (array_key_exists($key, $old))
                                            <span class="diff-old">{{ \Illuminate\Support\Str::limit(is_scalar($old[$key] ?? null) ? $old[$key] : json_encode($old[$key] ?? null), 40) }}</span>
                                            →
                                        @endif
                                        <span class="diff-new">{{ \Illuminate\Support\Str::limit(is_scalar($new[$key] ?? null) ? $new[$key] : json_encode($new[$key] ?? null), 40) }}</span>
                                    </div>
                                @empty
                                    —
                                @endforelse
                            </td>
                            <td class="num">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="staff-empty staff-empty--compact">
                                    <span class="staff-empty-icon">
                                        <x-icon name="receipt" :size="26" />
                                    </span>
                                    <h3>No other audit events</h3>
                                    <p>There is no additional audited activity for this account.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
