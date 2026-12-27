@extends('layouts.app')

@section('title', ' | Adjustment History')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Adjustment History — {{ $user->name }}</h5>
        <a href="{{ route('adjustments.index') }}" class="btn btn-outline-secondary btn-sm">Back to Adjustments</a>
    </div>
    <div class="card-body">
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <div class="text-muted small">Total Bonus</div>
                    <div class="fw-bold text-success">
                        +{{ number_format($adjustments->where('type', 'bonus')->sum('points'), 2) }}
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <div class="text-muted small">Total Minus</div>
                    <div class="fw-bold text-danger">
                        -{{ number_format($adjustments->where('type', 'minus')->sum('points'), 2) }}
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="text-center p-3 bg-light rounded">
                    <div class="text-muted small">Net Total</div>
                    <div class="fw-bold {{ $total >= 0 ? 'text-success' : 'text-danger' }}">
                        {{ $total >= 0 ? '+' : '' }}{{ number_format($total, 2) }}
                    </div>
                </div>
            </div>
        </div>

        <form method="GET" action="{{ route('adjustments.member_history', $user) }}" class="row g-3 mb-4">
            <div class="col-md-4">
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
        </form>

        @if ($adjustments->count())
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr>
                    <th>Date</th>
                    <th>Track</th>
                    <th class="text-center">Type</th>
                    <th class="text-end">Points</th>
                    <th>Reason</th>
                    <th class="text-end">Created By</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($adjustments as $adj)
                <tr @if ($adj->reversal_of) class="table-light" @endif>
                    <td>{{ $adj->effective_date }}</td>
                    <td>{{ $adj->track->name ?? '—' }}</td>
                    <td class="text-center">
                        <span class="badge bg-{{ $adj->type === 'bonus' ? 'success' : 'danger' }}">
                            {{ ucfirst($adj->type) }}
                        </span>
                        @if ($adj->reversal_of)
                        <span class="badge bg-info text-dark ms-1">Reversed</span>
                        @endif
                    </td>
                    <td class="text-end">
                        {{ $adj->type === 'bonus' ? '+' : '-' }}{{ number_format($adj->points, 2) }}
                    </td>
                    <td>{{ $adj->reason }}</td>
                    <td class="text-end">{{ $adj->creator->name ?? '—' }}</td>
                    <td class="text-end">
                        @can('reverse', $adj)
                        @if (!$adj->reversal_of)
                        <form action="{{ route('adjustments.reverse', $adj) }}" method="POST" class="d-inline">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-outline-warning btn-sm"
                                onclick="return confirm('Reverse this adjustment?')">
                                <i class="bi bi-arrow-repeat"></i> Reverse
                            </button>
                        </form>
                        @endif
                        @endcan
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="empty-state py-4">
            <p class="text-muted">No adjustment history for this member.</p>
        </div>
        @endif
    </div>
</div>
@endsection