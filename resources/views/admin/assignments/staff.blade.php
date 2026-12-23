@extends('layouts.app')

@section('title', ' | Track Staff')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Track Staff — {{ $track->name }}</h5>
        <a href="{{ route('tracks.show', $track) }}" class="btn btn-outline-secondary btn-sm">Back to Track</a>
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-8">
                <h6>Staff Assignments</h6>
                <p class="text-muted small">Staff assignments define what responsibilities a user has for this track.</p>
            </div>
            <div class="col-md-4 text-end">
                @can('assignStaff', $track)
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addStaffModal">
                    <i class="bi bi-person-plus"></i> Assign Staff
                </button>
                @endcan
            </div>
        </div>

        @if ($track->staffAssignments->count())
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr>
                    <th>User</th>
                    <th>Capacity</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($track->staffAssignments as $assignment)
                <tr>
                    <td>{{ $assignment->user->name }}</td>
                    <td><span class="badge bg-info text-dark">{{ ucwords(str_replace('_', ' ', $assignment->assignment_type)) }}</span></td>
                    <td class="text-end">
                        @can('assignStaff', $track)
                        <form action="{{ route('tracks.staff.detach', [$track, $assignment]) }}" method="POST" class="d-inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm"
                                onclick="return confirm('Remove this staff assignment? Historical records will be preserved.')">
                                <i class="bi bi-trash"></i> Remove
                            </button>
                        </form>
                        @endcan
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="empty-state py-4">
            <p class="text-muted">No staff assignments for this track.</p>
        </div>
        @endif
    </div>
</div>

<!-- Assign Staff Modal -->
@can('assignStaff', $track)
<div class="modal fade" id="addStaffModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tracks.staff.attach', $track) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Assign Staff to Track</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Select User <span class="text-danger">*</span></label>
                        <select name="user_id" class="form-select" required>
                            <option value="">Select a user</option>
                            @foreach ($availableUsers as $availableUser)
                            <option value="{{ $availableUser->id }}">{{ $availableUser->name }} ({{ $availableUser->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Capacity <span class="text-danger">*</span></label>
                        <select name="assignment_type" class="form-select" required>
                            @foreach ($capacities as $slug => $label)
                            <option value="{{ $slug }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Assign</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@endsection