@extends('layouts.app')

@section('title', ' | Adjustments')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Bonuses &amp; Minuses</h5>
        @can('create', \App\Models\MemberAdjustment::class)
        <a href="{{ route('adjustments.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus"></i> Record Adjustment
        </a>
        @endcan
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('adjustments.index') }}" class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label visually-hidden">Member</label>
                <select name="user" class="form-select form-select-sm">
                    <option value="">All Members</option>
                    @foreach ($users as $user)
                    <option value="{{ $user->id }}" {{ request('user') === $user->id ? 'selected' : '' }}>
                        {{ $user->name }}
                    </option>
                    @endforeach
                </select>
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
                <label class="form-label visually-hidden">Type</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <option value="bonus" {{ request('type') === 'bonus' ? 'selected' : '' }}>Bonus</option>
                    <option value="minus" {{ request('type') === 'minus' ? 'selected' : '' }}>Minus</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary w-100">Filter</button>
            </div>
        </form>

        @if ($adjustments->count())
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr>
                    <th>Member</th>
                    <th>Track</th>
                    <th class="text-center">Type</th>
                    <th class="text-end">Points</th>
                    <th>Effective Date</th>
                    <th>Reason</th>
                    <th class="text-end">Created By</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($adjustments as $adj)
                <tr>
                    <td>{{ $adj->user->name }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $adj->track->name }}</span></td>
                    <td class="text-center">
                        <span class="badge bg-{{ $adj->type === 'bonus' ? 'success' : 'danger' }}">
                            {{ ucfirst($adj->type) }}
                        </span>
                    </td>
                    <td class="text-end">
                        {{ $adj->type === 'bonus' ? '+' : '-' }}{{ number_format($adj->points, 2) }}
                    </td>
                    <td>{{ $adj->effective_date }}</td>
                    <td>{{ Str::limit($adj->reason, 60) }}</td>
                    <td class="text-end">{{ $adj->creator->name }}</td>
                    <td class="text-end">
                        <div class="btn-group">
                            @can('reverse', $adj)
                            <form action="{{ route('adjustments.reverse', $adj) }}" method="POST" class="d-inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn btn-outline-warning btn-sm"
                                    onclick="return confirm('Reverse this adjustment? This creates a reversing entry.')">
                                    <i class="bi bi-arrow-repeat"></i>
                                </button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $adjustments->links() }}
        @else
        <div class="empty-state py-4">
            <p class="text-muted">No adjustments found.</p>
        </div>
        @endif
    </div>
</div>
@endsection