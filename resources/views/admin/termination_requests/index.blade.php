@extends('layouts.app')

@section('title', ' | Termination Requests')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Termination Requests</h5>
        @can('create', \App\Models\TerminationRequest::class)
        <a href="{{ route('termination_requests.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus"></i> Submit Request
        </a>
        @endcan
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('termination_requests.index') }}" class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label visually-hidden">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $status)
                    <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>
                        {{ ucwords(str_replace('_', ' ', $status)) }}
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

        @if ($requests->count())
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                <tr>
                    <th>Target Member</th>
                    <th>Track</th>
                    <th>Reason</th>
                    <th class="text-center">Status</th>
                    <th>Submitted By</th>
                    <th>Submitted At</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                @foreach ($requests as $req)
                <tr>
                    <td>{{ $req->targetUser->name }}</td>
                    <td>{{ $req->track ? $req->track->name : 'Organization-wide' }}</td>
                    <td>{{ Str::limit($req->reason, 60) }}</td>
                    <td class="text-center">
                        <span class="status-badge bg-{{ $trStatusColors[$req->status] ?? 'secondary' }}">
                            {{ ucwords(str_replace('_', ' ', $req->status)) }}
                        </span>
                    </td>
                    <td>{{ $req->submitter->name }}</td>
                    <td>{{ $req->submitted_at->format('M d, Y H:i') }}</td>
                    <td class="text-end">
                        <div class="btn-group">
                            <a href="{{ route('termination_requests.show', $req) }}" class="btn btn-outline-secondary btn-sm">View</a>
                            @can('review', $req)
                            @if ($req->status === 'pending')
                            <a href="#" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#reviewModal{{ $req->id }}">
                                Review
                            </a>
                            @endif
                            @endcan
                        </div>
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $requests->links() }}
        @else
        <div class="empty-state py-4">
            <p class="text-muted">No termination requests found.</p>
        </div>
        @endif
    </div>
</div>

@php
$trStatusColors = [
    'pending' => 'warning',
    'under_review' => 'info',
    'needs_information' => 'warning',
    'approved' => 'success',
    'rejected' => 'danger',
    'cancelled' => 'secondary',
];
@endphp

@foreach ($requests as $req)
<div class="modal fade" id="reviewModal{{ $req->id }}" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('termination_requests.review', $req) }}" method="POST">
                @csrf @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title">Review Termination Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Member:</strong> {{ $req->targetUser->name }}</p>
                    <p><strong>Track:</strong> {{ $req->track ? $req->track->name : 'Organization-wide' }}</p>
                    <p><strong>Reason:</strong> {{ $req->reason }}</p>
                    @if ($req->requested_effective_date)
                    <p><strong>Requested Effective Date:</strong> {{ $req->requested_effective_date }}</p>
                    @endif

                    <div class="mb-3">
                        <label class="form-label">Decision <span class="text-danger">*</span></label>
                        <select name="decision" class="form-select" required>
                            <option value="under_review">Under Review</option>
                            <option value="needs_information">Needs Information</option>
                            <option value="approved">Approve</option>
                            <option value="rejected">Reject</option>
                        </select>
                        <div class="form-text">You cannot approve your own request.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Decision Reason</label>
                        <textarea name="decision_reason" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Effective Termination Date (if approved)</label>
                        <input type="date" name="effective_termination_date" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Decision</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
