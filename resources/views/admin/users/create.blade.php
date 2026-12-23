@extends('layouts.app')

@section('title', ' | Create User')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="card-title mb-0 fw-bold">Create User</h5>
    </div>
    <div class="card-body">
        @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form action="{{ route('users.store') }}" method="POST">
            @csrf

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                        value="{{ old('name') }}" required>
                    @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Email Address <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                        value="{{ old('email') }}" required>
                    @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                        required>
                    @error('password')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Minimum 8 characters.</div>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Password Confirmation <span class="text-danger">*</span></label>
                    <input type="password" name="password_confirmation"
                        class="form-control @error('password_confirmation') is-invalid @enderror" required>
                    @error('password_confirmation')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="is_active" class="form-select">
                        <option value="1" {{ old('is_active', true) ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ old('is_active') === '0' ? 'selected' : '' }}>Deactivated</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Roles <span class="text-muted small d-block">Select one or more roles</span></label>
                    <select name="roles[]" class="form-select" multiple size="6">
                        @foreach ($roles as $role)
                        <option value="{{ $role->name }}" {{ in_array($role->name, old('roles', [])) ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $role->name)) }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Track Memberships <span class="text-muted small d-block">Tracks this user belongs to as a member</span></label>
                    <select name="membership_track_ids[]" class="form-select" multiple size="6">
                        @foreach ($tracks as $track)
                        <option value="{{ $track->id }}" {{ in_array($track->id, old('membership_track_ids', [])) ? 'selected' : '' }}>
                            {{ $track->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-12">
                    <div class="card border-light">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">Staff Assignments <span class="text-muted small fw-normal">Assign board members, managers, and HR members to tracks</span></h6>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small">
                                Staff assignments are separate from track memberships. They define what responsibilities
                                a user has for a track (e.g., Technical Board, HR Member, etc.).
                            </p>
                            <div id="staff-assignments-container">
                                <!-- Dynamically populated via JavaScript -->
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-sm mt-2" onclick="addStaffAssignment()">
                                <i class="bi bi-plus"></i> Add Staff Assignment
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-12 d-flex justify-content-between">
                    <a href="{{ route('users.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Create User</button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
// Template for staff assignment rows
const staffTemplate = document.getElementById('staff-template').innerHTML;

function addStaffAssignment() {
    const container = document.getElementById('staff-assignments-container');
    const row = document.createElement('div');
    row.className = 'row g-2 staff-assignment-row mb-2 align-items-end';
    row.innerHTML = staffTemplate.replace(/__INDEX__/g, Date.now());
    container.appendChild(row);
}

function removeStaffAssignment(btn) {
    btn.closest('.staff-assignment-row').remove();
}
</script>

<script id="staff-template" type="text/template">
    <div class="col-md-4">
        <label class="form-label">Track</label>
        <select name="staff_assignments[__INDEX__][track_id]" class="form-select staff-track-select">
            <option value="">Select track</option>
            @foreach ($tracks as $track)
            <option value="{{ $track->id }}">{{ $track->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Capacity</label>
        <select name="staff_assignments[__INDEX__][capacities][]" class="form-select staff-capacity-select" multiple>
            <option value="technical_high_board">Technical High Board</option>
            <option value="operational_high_board">Operational High Board</option>
            <option value="technical_board">Technical Board / Instructor</option>
            <option value="operational_board_manager">Operational Board / Manager</option>
            <option value="operational_board_vice_manager">Operational Board / Vice Manager</option>
            <option value="hr_member">HR Member</option>
        </select>
    </div>
    <div class="col-md-2 d-flex align-items-end">
        <button type="button" class="btn btn-outline-danger w-100" onclick="removeStaffAssignment(this)">
            <i class="bi bi-trash"></i>
        </button>
    </div>
    <div class="col-md-2"></div>
</script>
@endpush

@endsection