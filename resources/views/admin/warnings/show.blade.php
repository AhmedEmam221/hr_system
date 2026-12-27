@extends('layouts.app')

@section('title', ' | Warning Details')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Warning #{{ $warning->id }}</h5>
        <a href="{{ route('warnings.index') }}" class="btn btn-outline-secondary btn-sm">Back to List</a>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <p class="mb-1"><strong>Target Member:</strong> {{ $warning->targetUser->name }}</td>
                <p class="mb-1"><strong>Track:</strong> {{ $warning->track->name }}</td>
                <p class="mb-1"><strong>Issued By:</strong> {{ $warning->issuer->name }}</td>
                <p class="mb-1"><strong>Issued At:</strong> {{ $warning->issued_at->format('M d, Y H:i') }}</td>
            </div>
            <div class="col-md-4">
                <p class="mb-1"><strong>Reason:</strong></p>
                <p>{{ $warning->reason }}</td>
                @if ($warning->source_request_id)
                <p class="mb-1"><strong>Source:</strong> Warning Request #{{ $warning->source_request_id }}</td>
                @endif
            </div>
            <div class="col-md-4">
                <div class="p-3 bg-light rounded">
                    <h6 class="text-muted small text-uppercase fw-bold">Related Audit Trail</h6>
                    @if ($warning->sourceRequest)
                    <p class="text-muted small">Request #{{ $warning->sourceRequest->id }} — {{ $warning->sourceRequest->status }}</td>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

@if ($warning->evidence->count())
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h6 class="card-title mb-0 fw-bold">Evidence Attachments</h6>
    </div>
    <div class="card-body">
        <ul class="list-group list-group-flush">
            @foreach ($warning->evidence as $evidence)
            <li class="list-group-item">
                <a href="{{ asset('storage/' . $evidence->file_path) }}" target="_blank">{{ $evidence->original_name }}</a>
                <span class="badge bg-light text-dark ms-2">{{ $evidence->mime_type }}</span>
            </li>
            @endforeach
        </ul>
    </div>
</div>
@endif
@endsection