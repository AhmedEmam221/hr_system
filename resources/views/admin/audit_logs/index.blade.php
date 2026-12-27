@extends('layouts.app')

@section('title', ' | Audit Log')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="card-title mb-0 fw-bold">Audit Log</h5>
        <div class="text-muted small">Append-only record of all system actions.</div>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('audit_logs.index') }}" class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label visually-hidden">Action</label>
                <input type="text" name="action" class="form-control form-control-sm"
                    placeholder="Filter by action" value="{{ request('action') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label visually-hidden">Actor</label>
                <select name="actor" class="form-select form-select-sm">
                    <option value="">All Actors</option>
                    @foreach ($users as $user)
                    <option value="{{ $user->id }}" {{ request('actor') === $user->id ? 'selected' : '' }}>
                        {{ $user->name }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label visually-hidden">Track</label>
                <select name="track" class="form-select form-select-sm">
                    <option value="">All Tracks</option>
                    @foreach ($tracks as $track)
                    <option value="{{ $track->id }}" {{ request('track') === $track->id ? 'selected' : '' }}>
                        {{ $track->name }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
            </div>
        </form>

        @if ($logs->count())
        <div class="table-responsive">
            <table class="table table-hover align-middle table-sm">
                <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Actor</th>
                    <th class="text-center">Action</th>
                    <th>Entity</th>
                    <th class="text-end">Entity ID</th>
                    <th>Member</th>
                    <th>Track</th>
                    <th class="text-end">Reason</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($logs as $log)
                <tr>
                    <td>{{ $log->created_at->format('M d, Y H:i:s') }}</td>
                    <td>{{ $log->actor->name ?? 'System' }}</td>
                    <td class="text-center"><span class="badge bg-light text-dark">{{ $log->action }}</span></td>
                    <td>{{ $log->entity_type }}</td>
                    <td class="text-end">{{ $log->entity_id }}</td>
                    <td>{{ $log->member->name ?? '—' }}</td>
                    <td>{{ $log->track->name ?? '—' }}</td>
                    <td class="text-end">{{ Str::limit($log->reason ?? '—', 40) }}</td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
        @else
        <div class="empty-state py-4">
            <p class="text-muted">No audit log entries found.</p>
        </div>
        @endif
    </div>
</div>
@endsection