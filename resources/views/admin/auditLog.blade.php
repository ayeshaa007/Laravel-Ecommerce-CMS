@extends('layouts.adminLayout')

@section('title', 'Audit Log')

@section('content')
<div class="audit-page">

    <div class="page-header">
        <div>
            <h1>Audit Log</h1>
            <p>Every sensitive staff action, who did it, and what changed.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('audit.log') }}" class="filter-bar">
        <select name="action" aria-label="Filter by action">
            <option value="">All actions</option>
            @foreach ($actions as $action)
                <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" aria-label="From date">
        <input type="date" name="to" value="{{ request('to') }}" aria-label="To date">
        <button type="submit">Filter</button>
    </form>

    <div class="table-container">
        <table class="table-admin">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Staff</th>
                    <th>Action</th>
                    <th>Record</th>
                    <th>Changes</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="num">{{ $log->created_at->format('d M Y, H:i') }}</td>
                        <td>{{ $log->admin?->name ?? 'Deleted user' }}</td>
                        <td><span class="badge badge--info">{{ $log->action }}</span></td>
                        <td>
                            @if ($log->model_type)
                                {{ class_basename($log->model_type) }} #{{ $log->model_id }}
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            @php
                                $old = $log->old_values ?? [];
                                $new = $log->new_values ?? [];
                                $keys = array_slice(array_keys($new ?: $old), 0, 4);
                            @endphp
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
                        <td class="num">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="no-products">No audit entries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">{{ $logs->links() }}</div>
</div>
@endsection
