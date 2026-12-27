@extends('layouts.app')

@section('title', ' | Warning Request Details')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Warning Request #{{ $warningRequest->id }}</h5>
        <a href="{{ route('warning_requests.index') }}" class="btn btn-outline-secondary btn-sm">Back to List</a>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <p class="mb-1"><strong>Target Member:</strong> {{ $warningRequest->targetUser->name }}</td>
                <p class="mb-1"><strong>Track:</strong> {{ $warningRequest->track->name }}</td>
                <p class="mb-1"><strong>Submitted By:</strong> {{ $warningRequest->submitter->name }}</td>
                <p class="mb-1"><strong>Submitted At:</strong> {{ $warningRequest->submitted_at->format('M d, Y H:i') }}</td>
            </div>
            <div class="col-md-4">
                <p class="mb-1"><strong>Status:</strong>
                    <span class="badge bg-{{ $reqStatusColors[$warningRequest->status] ?? 'secondary' }}">
                        {{ ucwords(str_replace('_', ' ', $warningRequest->status)) }}
                    </span>
                </td>
                <p class="mb-1"><strong>Reviewer:</strong> {{ $warningRequest->reviewer->name ?? '—' }}</td>
                <p class="mb-1"><strong>Reviewed At:</strong> {{ $warningRequest->reviewed_at ? $warningRequest->reviewed_at->format('M d, Y H:i') : '—' }}</td>
                @if ($warningRequest->warning_id)
                <p class="mb-1"><strong>Resulting Warning:</strong>
                    <a href="{{ route('warnings.show', $warningRequest->warning) }}" class="btn btn-outline-primary btn-sm">View Warning</a>
                </td>
                @endif
            </div>
            <div class="col-md-4">
                <p class="mb-1"><strong>Reason:</strong></p>
                <p>{{ $warningRequest->reason }}</td>
                @if ($warningRequest->decision_reason)
                <p class="mb-1"><strong>Decision Reason:</strong></td>
                <p>{{ $warningRequest->decision_reason }}</td>
                @endif
            </div>
        </div>
    </div>
</div>

@if ($warningRequest->evidence->count())
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="card-title mb-0 fw-bold">Evidence Attachments</h6>
    </div>
    <div class="card-body">
        <ul class="list-group list-group-flush">
            @foreach ($warningRequest->evidence as $evidence)
            <li class="list-group-item">
                <a href="{{ asset('storage/' . $evidence->file_path) }}" target="_blank">{{ $evidence->original_name }}</a>
                <span class="badge bg-light text-dark ms-2">{{ $evidence->mime_type }}</span>
                <span class="text-muted small">Uploaded by {{ $evidence->uploader->name }}</span>
            </li>
            @endforeach
        </ul>
    </div>
</div>
@endif

@php
$reqStatusColors = [
    'pending' => 'warning',
    'under_review' => 'info',
    'needs_information' => 'warning',
    'approved' => 'success',
    'rejected' => 'danger',
    'cancelled' => 'secondary',
];
@endphp

@endsection