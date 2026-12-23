@extends('layouts.app')

@section('title', ' | Track Members')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Track Members — {{ $track->name }}</h5>
        <a href="{{ route('tracks.show', $track) }}" class="btn btn-outline-secondary btn-sm">Back to Track</a>
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-8">
                <h6>Current Members ({{ $track->members->count() }})</h6>
            </div>
            <div class="col-md-4 text-end">
                @can('assignMembers', $track)
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addMemberModal">
                    <i class="bi bi-person-plus"></i> Add Member
                </button>
                @endcan
            </div>
        </div>

        @if ($track->members->count())
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Roles</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($track->members as $member)
                <tr>
                    <td>{{ $member->name }}</td>
                    <td>{{ $member->email }}</td>
                    <td>
                        @foreach ($member->roles as $role)
                        <span class="badge bg-light text-dark border">{{ ucwords(str_replace('_', ' ', $role->name)) }}</span>
                        @endforeach
                    </td>
                    <td class="text-end">
                        @can('assignMembers', $track)
                        <form action="{{ route('tracks.memberships.detach', [$track, $member]) }}" method="POST" class="d-inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm"
                                onclick="return confirm('Remove {{ $member->name }} from this track? Historical records will be preserved.')">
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
            <p class="text-muted">No members assigned to this track.</p>
        </div>
        @endif
    </div>
</div>

<!-- Add Member Modal -->
@can('assignMembers', $track)
<div class="modal fade" id="addMemberModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('tracks.memberships.attach', $track) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Add Member to Track</h5>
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
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Member</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endcan

@endsection