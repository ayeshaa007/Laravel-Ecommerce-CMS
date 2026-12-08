@extends('layouts.adminLayout')

@section('title', 'Staff Management')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}">
@endpush

@section('content')
<div class="staff-page">

    <div class="page-head">
        <div>
            <span class="eyebrow">Access control</span>
            <h1>Staff Management</h1>
            <p>Manage administrator accounts, staff roles and access to the AYZORA console.</p>
        </div>

        @can('audit.view')
            <a href="{{ route('audit.log') }}" class="btn btn-outline">
                <x-icon name="receipt" :size="16" />
                View audit log
            </a>
        @endcan
    </div>

    <div class="staff-stats" aria-label="Staff summary">
        <div class="staff-stat">
            <span>Administrator accounts</span>
            <strong>{{ $stats['total'] }}</strong>
            <small>All admin accounts</small>
        </div>
        <div class="staff-stat">
            <span>Mapped staff</span>
            <strong>{{ $stats['mapped'] }}</strong>
            <small>Holding a canonical staff role</small>
        </div>
        <div class="staff-stat staff-stat--warning">
            <span>Unmapped admins</span>
            <strong>{{ $stats['unmapped'] }}</strong>
            <small>No staff role assigned</small>
        </div>
        <div class="staff-stat staff-stat--accent">
            <span>Super Admins</span>
            <strong>{{ $stats['super_admins'] }}</strong>
            <small>Full console access</small>
        </div>
    </div>

    <form method="GET" action="{{ route('staff.index') }}" class="staff-filters">
        <div class="staff-filter-search">
            <label for="staff-search" class="sr-only">Search staff</label>
            <input
                id="staff-search"
                type="search"
                name="search"
                value="{{ $search }}"
                maxlength="100"
                placeholder="Search by name or email..."
                autocomplete="off"
            >
            <x-icon name="search" :size="17" />
        </div>

        <div class="staff-filter-role">
            <label for="staff-role">Role</label>
            <select id="staff-role" name="role">
                <option value="all" @selected($roleFilter === 'all')>All roles</option>
                @foreach ($availableRoles as $role)
                    <option value="{{ $role }}" @selected($roleFilter === $role)>{{ $role }}</option>
                @endforeach
                <option value="unmapped" @selected($roleFilter === 'unmapped')>Unmapped</option>
            </select>
        </div>

        <div class="staff-filter-actions">
            <button type="submit" class="btn btn-primary">Filter</button>

            @if ($search !== '' || $roleFilter !== 'all')
                <a href="{{ route('staff.index') }}" class="btn btn-outline">Clear</a>
            @endif
        </div>
    </form>

    <div class="staff-card">
        <div class="staff-card-head">
            <div>
                <h2>Administrator accounts</h2>
                <p>Only accounts with the administrator account type are shown here.</p>
            </div>
            <span class="staff-count">
                {{ $staff->total() }} {{ \Illuminate\Support\Str::plural('account', $staff->total()) }}
            </span>
        </div>

        <div class="staff-table-wrap">
            <table class="table-admin staff-table">
                <thead>
                    <tr>
                        <th scope="col">Staff member</th>
                        <th scope="col">Email</th>
                        <th scope="col">Staff role</th>
                        <th scope="col">Account status</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($staff as $member)
                        @php
                            $memberRoles = $member->roles
                                ->pluck('name')
                                ->filter(fn ($role) => in_array($role, $availableRoles, true))
                                ->values();
                        @endphp

                        <tr>
                            <td>
                                <div class="staff-member">
                                    <span class="staff-avatar" aria-hidden="true">
                                        {{ strtoupper(substr($member->name, 0, 1)) }}
                                    </span>
                                    <div>
                                        <strong>
                                            <a href="{{ route('staff.show', $member->id) }}">{{ $member->name }}</a>
                                            @if ($member->id === $currentUserId)
                                                <span class="badge badge--info staff-you">You</span>
                                            @endif
                                        </strong>
                                        <small>Admin #{{ $member->id }}</small>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="staff-email">{{ $member->email }}</span>
                            </td>

                            <td>
                                <div class="staff-role-list">
                                    @forelse ($memberRoles as $role)
                                        <span class="badge {{ $role === \App\Support\Rbac::SUPER_ADMIN ? 'badge--purple' : ($role === \App\Support\Rbac::CATALOG_MANAGER ? 'badge--info' : 'badge--success') }}">
                                            {{ $role }}
                                        </span>
                                    @empty
                                        <span class="badge badge--warning">Unmapped</span>
                                    @endforelse
                                </div>
                            </td>

                            <td>
                                @if ($memberRoles->isNotEmpty())
                                    <span class="badge badge--success">Active</span>
                                @elseif ($member->permissions->isNotEmpty())
                                    <span class="badge badge--info">Direct access</span>
                                @else
                                    <span class="badge badge--warning">Pending access</span>
                                @endif
                            </td>

                            <td class="staff-row-actions">
                                <a href="{{ route('staff.show', $member->id) }}" class="btn btn-outline staff-btn-sm">
                                    Manage
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="staff-empty">
                                    <span class="staff-empty-icon">
                                        <x-icon name="users" :size="30" />
                                    </span>
                                    <h3>No administrator accounts found</h3>
                                    @if ($search !== '' || $roleFilter !== 'all')
                                        <p>No staff match the current search or role filter.</p>
                                        <a href="{{ route('staff.index') }}" class="btn btn-outline">Clear filters</a>
                                    @else
                                        <p>There are no administrator accounts to manage yet.</p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($staff->hasPages())
            <div class="staff-pagination">
                {{ $staff->links('pagination.ayzora') }}
            </div>
        @endif
    </div>
</div>
@endsection
