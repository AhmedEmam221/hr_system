@extends('layouts.app')

@section('title', ' | Meetings')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Meetings</h5>
        @can('create', \App\Models\Meeting::class)
        <a href="{{ route('meetings.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-calendar-plus"></i> New Meeting
        </a>
        @endcan
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('meetings.index') }}" class="row g-3 mb-4">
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
                    <option value="" {{ request('track') === '' ? 'selected' : '' }}>Organization-wide</option>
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
        </form>

        @if ($meetings->count())
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr>
                    <th>Title</th>
                    <th>Track</th>
                    <th>Date / Time</th>
                    <th>Organizer</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($meetings as $meeting)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $meeting->title }}</div>
                        @if ($meeting->description)
                        <div class="text-muted small">{{ Str::limit($meeting->description, 60) }}</div>
                        @endif
                    </td>
                    <td>
                        @if ($meeting->track)
                        <span class="badge bg-light text-dark border">{{ $meeting->track->name }}</span>
                        @else
                        <span class="badge bg-info text-dark">Organization-wide</span>
                        @endif
                    </td>
                    <td>
                        <div>{{ \Carbon\Carbon::parse($meeting->starts_at)->format('M d, Y H:i') }}</div>
                        @if ($meeting->ends_at)
                        <div class="text-muted small">to {{ \Carbon\Carbon::parse($meeting->ends_at)->format('H:i') }}</div>
                        @endif
                    </td>
                    <td>{{ $meeting->organizer->name }}</td>
                    <td class="text-center">
                        <span class="status-badge bg-{{ $meetingStatusColors[$meeting->status] ?? 'secondary' }} text-white">
                            {{ ucfirst($meeting->status) }}
                        </span>
                    </td>
                    <td class="text-end">
                        <div class="btn-group">
                            <a href="{{ route('meetings.show', $meeting) }}" class="btn btn-outline-secondary btn-sm">View</a>
                            @can('update', $meeting)
                            <a href="{{ route('meetings.edit', $meeting) }}" class="btn btn-outline-primary btn-sm">Edit</a>
                            @endcan
                        </div>
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $meetings->links() }}
        @else
        <div class="empty-state py-4">
            <p class="text-muted">No meetings found.</p>
        </div>
        @endif
    </div>
</div>

@php
$meetingStatusColors = [
    'scheduled' => 'primary',
    'ongoing' => 'warning',
    'completed' => 'success',
    'cancelled' => 'secondary',
];
@endphp

@endsection