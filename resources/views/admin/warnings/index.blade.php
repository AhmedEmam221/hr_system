@extends('layouts.app')

@section('title', ' | Warnings')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="card-title mb-0 fw-bold">Official Warnings</h5>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('warnings.index') }}" class="row g-3 mb-4">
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
            <div class="col-md-3">
                <label class="form-label visually-hidden">Target Member</label>
                <select name="target_user" class="form-select form-select-sm">
                    <option value="">All Members</option>
                    @foreach ($users as $user)
                    <option value="{{ $user->id }}" {{ request('target_user') === $user->id ? 'selected' : '' }}>
                        {{ $user->name }}
                    </option>
                    @endforeach
                </select>
            </div>
        </form>

        @if ($warnings->count())
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr>
                    <th>Target Member</th>
                    <th>Track</th>
                    <th>Reason</th>
                    <th>Issued By</th>
                    <th>Issued At</th>
                    <th class="text-end">Source</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($warnings as $warning)
                <tr>
                    <td>{{ $warning->targetUser->name }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $warning->track->name }}</span></td>
                    <td>{{ Str::limit($warning->reason, 60) }}</td>
                    <td>{{ $warning->issuer->name }}</td>
                    <td>{{ $warning->issued_at->format('M d, Y H:i') }}</td>
                    <td class="text-end">
                        @if ($warning->source_request_id)
                        Request #{{ $warning->source_request_id }}
                        @else
                        Direct
                        @endif
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $warnings->links() }}
        @else
        <div class="empty-state py-4">
            <p class="text-muted">No warnings found.</p>
        </div>
        @endif
    </div>
</div>
@endsection