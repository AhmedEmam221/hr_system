@extends('layouts.app')

@section('title', ' | Tracks')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Tracks</h5>
        @can('create', \App\Models\Track::class)
        <a href="{{ route('tracks.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-layout-sidebar"></i> Add Track
        </a>
        @endcan
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('tracks.index') }}" class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label visually-hidden">Search</label>
                <input type="text" name="search" class="form-control form-control-sm"
                    placeholder="Search by name" value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label visually-hidden">Category</label>
                <select name="category" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    @foreach ($categories as $category)
                    <option value="{{ $category }}" {{ request('category') === $category ? 'selected' : '' }}>
                        {{ ucfirst($category) }}
                    </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label visually-hidden">Status</label>
                <select name="is_active" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                @if (request()->hasAny(['search', 'category', 'is_active']))
                <a href="{{ route('tracks.index') }}" class="btn btn-outline-secondary w-100 btn-sm">Clear</a>
                @endif
            </div>
        </form>

        @if ($tracks->count())
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Category</th>
                    <th>Members</th>
                    <th>Staff</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($tracks as $track)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $track->name }}</div>
                        @if ($track->description)
                        <div class="text-muted small">{{ $track->description }}</div>
                        @endif
                    </td>
                    <td><code class="text-muted">{{ $track->slug }}</code></td>
                    <td><span class="badge bg-light text-dark border">{{ ucfirst($track->category) }}</span></td>
                    <td>{{ $track->members->count() }}</td>
                    <td>{{ $track->staffAssignments->count() }}</td>
                    <td class="text-center">
                        <span class="status-badge bg-{{ $track->is_active ? 'success' : 'secondary' }} text-white">
                            {{ $track->is_active ? 'Active' : 'Inactive' }}
                        </span>
                    </td>
                    <td class="text-end">
                        <div class="btn-group">
                            <a href="{{ route('tracks.show', $track) }}" class="btn btn-outline-secondary btn-sm">View</a>
                            @can('update', $track)
                            <a href="{{ route('tracks.edit', $track) }}" class="btn btn-outline-primary btn-sm">Edit</a>
                            @endcan
                            <a href="{{ route('tracks.memberships', $track) }}" class="btn btn-outline-info btn-sm">Members</a>
                            <a href="{{ route('tracks.staff', $track) }}" class="btn btn-outline-warning btn-sm">Staff</a>
                        </div>
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $tracks->links() }}
        @else
        <div class="empty-state py-4">
            <p class="text-muted">No tracks found.</p>
        </div>
        @endif
    </div>
</div>
@endsection