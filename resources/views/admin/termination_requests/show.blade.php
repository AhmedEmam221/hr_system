@extends('layouts.app')

@section('title', ' | Termination Request Details')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Termination Request #{{ $terminationRequest->id }}</h5>
        <a href="{{ route('termination_requests.index') }}" class="btn btn-outline-secondary btn-sm">Back to List</a>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <p class="mb-1"><strong>Target Member:</strong> {{ $terminationRequest->targetUser->name }}</td>
                <p class="mb-1"><strong>Track:</strong> {{ $terminationRequest->track ? $terminationRequest->track->name : 'Organization-wide' }}</td>
                <p class="mb-1"><strong>Submitted By:</strong> {{ $terminationRequest->submitter->name }}</td>
                <p class="mb-1"><strong>Submitted At:</strong> {{ $terminationRequest->submitted_at->format('M d, Y H:i') }}</td>
            </div>
            <div class="col-md-4">
                <p class="mb-1"><strong>Status:</strong>
                    <span class="badge bg-{{ $trStatusColors[$terminationRequest->status] ?? 'secondary' }}">
                        {{ ucwords(str_replace('_', ' ', $terminationRequest->status)) }}
                    </span>
                </td>
                <p class="mb-1"><strong>Reviewer:</strong> {{ $terminationRequest->reviewer->name ?? '—' }}</td>
                <p class="mb-1"><strong>Reviewed At:</strong> {{ $terminationRequest->reviewed_at ? $terminationRequest->reviewed_at->format('M d, Y H:i') : '—' }}</td>
                <p class="mb-1"><strong>Effective Date:</strong> {{ $terminationRequest->effective_termination_date ?? '—' }}</td>
            </div>
            <div class="col-md-4">
                <p class="mb-1"><strong>Reason:</strong></td>
                <p>{{ $terminationRequest->reason }}</td>
                @if ($terminationRequest->evidence_summary)
                <p class="mb-1"><strong>Evidence Summary:</strong></td>
                <p>{{ $terminationRequest->evidence_summary }}</td>
                @endif
                @if ($terminationRequest->decision_reason)
                <p class="mb-1"><strong>Decision Reason:</strong></td>
                <p>{{ $terminationRequest->decision_reason }}</td>
                @endif
            </div>
        </div>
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

@endsection