@extends('layouts.app')

@section('title', ' | Track: {{ $track->name }}')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">{{ $track->name }}</h5>
        @can('update', $track)
        <a href="{{ route('tracks.edit', $track) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil"></i> Edit
        </a>
        @endcan
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <p class="mb-1"><strong>Slug:</strong> <code>{{ $track->slug }}</code></p>
                <p class="mb-1"><strong>Category:</strong> {{ ucfirst($track->category) }}</p>
                <p class="mb-1"><strong>Description:</strong> {{ $track->description ?? '—' }}</p>
            </div>
            <div class="col-md-4">
                <p class="mb-1"><strong>Status:</strong>
                    <span class="badge bg-{{ $track->is_active ? 'success' : 'secondary' }} text-white">
                        {{ $track->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </p>
                <p class="mb-1"><strong>Members:</strong> {{ $track->members->count() }}</p>
                <p class="mb-1"><strong>Staff Assignments:</strong> {{ $track->staffAssignments->count() }}</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="card-title mb-0 fw-bold">Members</h6>
            </div>
            <div class="card-body">
                @if ($track->members->count())
                <ul class="list-group list-group-flush">
                    @foreach ($track->members as $member)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>{{ $member->name }}</span>
                            <span class="text-muted small">{{ $member->email }}</span>
                        </div>
                    </li>
                    @endforeach
                </ul>
                @else
                <p class="text-muted small">No members assigned to this track.</p>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="card-title mb-0 fw-bold">Staff Assignments</h6>
            </div>
            <div class="card-body">
                @if ($track->staffAssignments->count())
                <ul class="list-group list-group-flush">
                    @foreach ($track->staffAssignments as $assignment)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>{{ $assignment->user->name }}</span>
                            <span class="badge bg-info text-dark">{{ ucwords(str_replace('_', ' ', $assignment->assignment_type)) }}</span>
                        </div>
                    </li>
                    @endforeach
                </ul>
                @else
                <p class="text-muted small">No staff assignments for this track.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection