@extends('layouts.app')

@section('title', ' | Users')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Users</h5>
        @can('create', \App\Models\User::class)
        <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus"></i> Add User
        </a>
        @endcan
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('users.index') }}" class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label visually-hidden">Search</label>
                <input type="text" name="search" class="form-control form-control-sm"
                    placeholder="Search by name or email" value="{{ request('search') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label visually-hidden">Role</label>
                <select name="role" class="form-select form-select-sm">
                    <option value="">All Roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->name }}" {{ request('role') === $role->name ? 'selected' : '' }}>
                            {{ ucwords(str_replace('_', ' ', $role->name)) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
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
                <select name="is_active" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Deactivated</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
            </div>
            <div class="col-md-1 d-flex align-items-end">
                @if (request()->hasAny(['search', 'role', 'track', 'is_active']))
                    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary w-100 btn-sm">Clear</a>
                @endif
            </div>
        </form>

        @if ($users->count())
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Roles</th>
                    <th>Tracks</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($users as $user)
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="avatar-circle me-2 bg-light text-muted d-flex align-items-center justify-content-center" style="width:32px;height:32px;">
                                {{ Str::upper(Str::substr($user->name, 0, 1)) }}
                            </div>
                            <div>
                                <div class="fw-semibold">{{ $user->name }}</div>
                                <div class="text-muted small">{{ $user->email }}</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ $user->email }}</td>
                    <td>
                        @foreach ($user->roles as $role)
                            <span class="badge bg-{{ $roleColors[$role->name] ?? 'secondary' }}">{{ ucwords(str_replace('_', ' ', $role->name)) }}</span>
                        @endforeach
                    </td>
                    <td>
                        @foreach ($user->tracks as $track)
                            <span class="badge bg-light text-dark border">{{ $track->name }}</span>
                        @endforeach
                    </td>
                    <td class="text-center">
                        <span class="status-badge bg-{{ $user->isActive() ? 'success' : 'danger' }} text-white">
                            {{ $user->isActive() ? 'Active' : 'Deactivated' }}
                        </span>
                    </td>
                    <td class="text-end">
                        <div class="btn-group">
                            <a href="{{ route('users.show', $user) }}" class="btn btn-outline-secondary btn-sm">View</a>
                            @can('update', $user)
                            <a href="{{ route('users.edit', $user) }}" class="btn btn-outline-primary btn-sm">Edit</a>
                            @endcan
                            @can('deactivate', $user)
                            @if ($user->isActive())
                            <form action="{{ route('users.deactivate', $user) }}" method="POST" class="d-inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-outline-danger btn-sm"
                                    onclick="return confirm('Deactivating this user will prevent them from logging in. Historical records will be preserved. Continue?')">
                                    Deactivate
                                </button>
                            </form>
                            @else
                            <form action="{{ route('users.reactivate', $user) }}" method="POST" class="d-inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-outline-success btn-sm">Reactivate</button>
                            </form>
                            @endif
                            @endcan
                        </div>
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
        @else
        <div class="empty-state py-4">
            <p class="text-muted">No users found matching your criteria.</p>
        </div>
        @endif
    </div>
</div>

@endsection

@php
$roleColors = [
    'bod' => 'danger', 'campus_director' => 'danger', 'vice_campus_director' => 'danger',
    'hr_manager' => 'info',
    'technical_high_board' => 'warning', 'operational_high_board' => 'warning',
    'technical_board' => 'primary', 'operational_board_manager' => 'primary', 'operational_board_vice_manager' => 'primary',
    'hr_member' => 'secondary',
];
@endphp
