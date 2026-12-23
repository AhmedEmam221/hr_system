@extends('layouts.app')

@section('title', ' | User Profile')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">{{ $user->name }}</h5>
        @can('update', $user)
        <a href="{{ route('users.edit', $user) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil"></i> Edit
        </a>
        @endcan
    </div>
    <div class="row g-0 card-body">
        <div class="col-md-4">
            <div class="text-center py-3">
                <div class="avatar-circle bg-light text-muted d-flex align-items-center justify-content-center mx-auto mb-2" style="width:80px;height:80px;font-size:2rem;">
                    {{ Str::upper(Str::substr($user->name, 0, 1)) }}
                </div>
                <h6 class="fw-semibold">{{ $user->name }}</h6>
                <p class="text-muted small">{{ $user->email }}</p>
                <span class="badge bg-{{ $user->isActive() ? 'success' : 'danger' }} mb-2">
                    {{ $user->isActive() ? 'Active' : 'Deactivated' }}
                </span>
                <div class="mt-2">
                    @foreach ($user->roles as $role)
                    <span class="badge bg-{{ $roleColors[$role->name] ?? 'secondary' }}">{{ ucwords(str_replace('_', ' ', $role->name)) }}</span>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="col-md-8 border-start">
            <div class="row">
                <div class="col-6">
                    <div class="p-3 border-bottom">
                        <h6 class="text-muted small text-uppercase fw-bold">Email Verified</h6>
                        <p class="mb-0">{{ $user->email_verified_at ? $user->email_verified_at->format('M d, Y H:i') : 'No' }}</p>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-3 border-bottom">
                        <h6 class="text-muted small text-uppercase fw-bold">Member Since</h6>
                        <p class="mb-0">{{ $user->created_at->format('M d, Y') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="card-title mb-0 fw-bold">Track Memberships</h6>
            </div>
            <div class="card-body">
                @if ($user->trackMemberships->count())
                <ul class="list-group list-group-flush">
                    @foreach ($user->trackMemberships as $membership)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>{{ $membership->track->name }}</span>
                            <span class="badge bg-light text-dark border">{{ ucfirst($membership->track->category) }}</span>
                        </div>
                    </li>
                    @endforeach
                </ul>
                @else
                <p class="text-muted small">No track memberships.</p>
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
                @if ($user->trackStaffAssignments->count())
                <ul class="list-group list-group-flush">
                    @foreach ($user->trackStaffAssignments as $assignment)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <span>{{ $assignment->track->name }}</span>
                            <span class="badge bg-info text-dark">{{ ucwords(str_replace('_', ' ', $assignment->assignment_type)) }}</span>
                        </div>
                    </li>
                    @endforeach
                </ul>
                @else
                <p class="text-muted small">No staff assignments.</p>
                @endif
            </div>
        </div>
    </div>
</div>

@php
$roleColors = [
    'bod' => 'danger', 'campus_director' => 'danger', 'vice_campus_director' => 'danger',
    'hr_manager' => 'info',
    'technical_high_board' => 'warning', 'operational_high_board' => 'warning',
    'technical_board' => 'primary', 'operational_board_manager' => 'primary', 'operational_board_vice_manager' => 'primary',
    'hr_member' => 'secondary',
];
@endphp

@endsection