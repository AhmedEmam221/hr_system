@extends('layouts.app')

@section('title', ' | Sessions')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Sessions</h5>
        @can('create', \App\Models\Session::class)
        <a href="{{ route('sessions.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-calendar-plus"></i> New Session
        </a>
        @endcan
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('sessions.index') }}" class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label visually-hidden">Search</label>
                <input type="text" name="search" class="form-control form-control-sm"
                    placeholder="Search by title or description" value="{{ request('search') }}">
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
            <div class="col-md-2">
                <label class="form-label visually-hidden">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $status)
                    <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>
                        {{ ucfirst($status) }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                @if (request()->hasAny(['search', 'track', 'status']))
                <a href="{{ route('sessions.index') }}" class="btn btn-outline-secondary w-100 btn-sm">Clear</a>
                @endif
            </div>
        </form>

        @if ($sessions->count())
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr>
                    <th>Title</th>
                    <th>Track</th>
                    <th>Date / Time</th>
                    <th>Location</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($sessions as $session)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $session->title }}</div>
                        @if ($session->description)
                        <div class="text-muted small">{{ Str::limit($session->description, 80) }}</div>
                        @endif
                    </td>
                    <td><span class="badge bg-light text-dark border">{{ $session->track->name }}</span></td>
                    <td>
                        <div>{{ \Carbon\Carbon::parse($session->starts_at)->format('M d, Y H:i') }}</div>
                        @if ($session->ends_at)
                        <div class="text-muted small">to {{ \Carbon\Carbon::parse($session->ends_at)->format('H:i') }}</div>
                        @endif
                    </td>
                    <td>{{ $session->location ?? $session->meeting_link ?? '—' }}</td>
                    <td class="text-center">
                        <span class="status-badge bg-{{ $sessionColors[$session->status] ?? 'secondary' }} text-white">
                            {{ ucfirst($session->status) }}
                        </span>
                    </td>
                    <td class="text-end">
                        <div class="btn-group">
                            <a href="{{ route('sessions.show', $session) }}" class="btn btn-outline-secondary btn-sm">View</a>
                            @can('update', $session)
                            <a href="{{ route('sessions.edit', $session) }}" class="btn btn-outline-primary btn-sm">Edit</a>
                            @endcan
                            @can('recordAttendance', $session)
                            <a href="{{ route('sessions.attendance', $session) }}" class="btn btn-outline-success btn-sm">
                                <i class="bi bi-check2"></i> Attendance
                            </a>
                            @endcan
                        </div>
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $sessions->links() }}
        @else
        <div class="empty-state py-4">
            <p class="text-muted">No sessions found.</p>
        </div>
        @endif
    </div>
</div>

@php
$sessionColors = [
    'scheduled' => 'primary',
    'in_progress' => 'warning',
    'completed' => 'success',
    'cancelled' => 'secondary',
];
@endphp

@endsection