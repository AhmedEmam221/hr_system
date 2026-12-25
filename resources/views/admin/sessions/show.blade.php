@extends('layouts.app')

@section('title', ' | Session: {{ $session->title }}')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">{{ $session->title }}</h5>
        @can('update', $session)
        <a href="{{ route('sessions.edit', $session) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil"></i> Edit
        </a>
        @endcan
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <p class="mb-1"><strong>Track:</strong> {{ $session->track->name }}</p>
                <p class="mb-1"><strong>Created by:</strong> {{ $session->creator->name }}</p>
                <p class="mb-1"><strong>Attendance Monitor:</strong>
                    {{ $session->attendanceMonitor ? $session->attendanceMonitor->name : '—' }}
                </p>
            </div>
            <div class="col-md-4">
                <p class="mb-1"><strong>Starts:</strong>
                    {{ \Carbon\Carbon::parse($session->starts_at)->format('M d, Y H:i') }}</p>
                <p class="mb-1"><strong>Ends:</strong>
                    {{ $session->ends_at ? \Carbon\Carbon::parse($session->ends_at)->format('M d, Y H:i') : '—' }}</p>
                <p class="mb-1"><strong>Status:</strong>
                    <span class="badge bg-{{ $sessionColors[$session->status] ?? 'secondary' }} text-white">
                        {{ ucfirst($session->status) }}
                    </span>
                </p>
            </div>
            <div class="col-md-4">
                <p class="mb-1"><strong>Location:</strong> {{ $session->location ?? '—' }}</p>
                <p class="mb-1"><strong>Meeting Link:</strong>
                    {{ $session->meeting_link ? '<a href="'.$session->meeting_link.'" target="_blank">'.$session->meeting_link.'</a>' : '—' }}
                </p>
                @if ($summary)
                <p class="mb-1"><strong>Total Attendees:</strong>
                    {{ array_sum($summary) }}</p>
                @endif
            </div>
        </div>

        @if ($session->description)
        <div class="mt-3">
            <strong>Description:</strong>
            <p>{{ $session->description }}</p>
        </div>
        @endif
    </div>
</div>

@if ($summary && array_sum($summary) > 0)
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white">
        <h6 class="card-title mb-0 fw-bold">Attendance Summary</h6>
    </div>
    <div class="card-body">
        <div class="row">
            @foreach (['present' => 'success', 'absent' => 'danger', 'late' => 'warning', 'excused' => 'info'] as $status => $color)
            <div class="col-md-3 mb-3">
                <div class="text-center p-3 border rounded">
                    <div class="badge bg-{{ $color }}">{{ ucfirst($status) }}</div>
                    <div class="fs-4 fw-bold mt-2">{{ $summary[$status] ?? 0 }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
@endif

<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="card-title mb-0 fw-bold">Attendance Records</h6>
            </div>
            <div class="card-body">
                @if ($session->attendances->count())
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                        <tr>
                            <th>Member</th>
                            <th class="text-center">Status</th>
                            <th>Reason</th>
                            <th>Recorded by</th>
                            <th>Recorded at</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($session->attendances as $attendance)
                        <tr>
                            <td>{{ $attendance->user->name }}</td>
                            <td class="text-center">
                                <span class="badge bg-{{ $statusColors[$attendance->status] ?? 'secondary' }}">
                                    {{ ucfirst($attendance->status) }}
                                </span>
                            </td>
                            <td>{{ $attendance->reason ?? '—' }}</td>
                            <td>{{ $attendance->recorder->name }}</td>
                            <td>{{ $attendance->created_at->format('M d, Y H:i') }}</td>
                        </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="empty-state py-4">
                    <p class="text-muted">No attendance records yet.</p>
                </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="card-title mb-0 fw-bold">Quick Actions</h6>
            </div>
            <div class="card-body">
                @can('recordAttendance', $session)
                <a href="{{ route('sessions.attendance', $session) }}" class="btn btn-primary w-100 mb-2">
                    <i class="bi bi-check2 me-2"></i> Record Attendance
                </a>
                @endcan
                <a href="{{ route('sessions.index') }}" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-arrow-left me-2"></i> Back to Sessions
                </a>
            </div>
        </div>
    </div>
</div>

@php
$statusColors = [
    'present' => 'success',
    'absent' => 'danger',
    'late' => 'warning',
    'excused' => 'info',
];
$sessionColors = [
    'scheduled' => 'primary',
    'in_progress' => 'warning',
    'completed' => 'success',
    'cancelled' => 'secondary',
];
@endphp

@endsection