@extends('layouts.app')

@section('title', ' | Audit Log Entry')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Audit Log Entry</h5>
        <a href="{{ route('audit_logs.index') }}" class="btn btn-outline-secondary btn-sm">Back to List</a>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <p class="mb-1"><strong>Action:</strong> {{ $auditLog->action }}</td>
                <p class="mb-1"><strong>Entity Type:</strong> {{ $auditLog->entity_type }}</td>
                <p class="mb-1"><strong>Entity ID:</strong> {{ $auditLog->entity_id }}</td>
                <p class="mb-1"><strong>Actor:</strong> {{ $auditLog->actor->name ?? 'System' }}</td>
                <p class="mb-1"><strong>Timestamp:</strong> {{ $auditLog->created_at->format('M d, Y H:i:s') }}</td>
                <p class="mb-1"><strong>IP Address:</strong> {{ $auditLog->ip ?? '—' }}</td>
            </div>
            <div class="col-md-6">
                <p class="mb-1"><strong>Member:</strong> {{ $auditLog->member->name ?? '—' }}</td>
                <p class="mb-1"><strong>Track:</strong> {{ $auditLog->track->name ?? '—' }}</td>
                <p class="mb-1"><strong>Approval Request ID:</strong> {{ $auditLog->approval_request_id ?? '—' }}</td>
                <p class="mb-1"><strong>Correlation ID:</strong> {{ $auditLog->request_correlation_id ?? '—' }}</td>
                @if ($auditLog->reason)
                <p class="mb-1"><strong>Reason:</strong></td>
                <p>{{ $auditLog->reason }}</td>
                @endif
            </div>
        </div>

        @if ($auditLog->before || $auditLog->after)
        <div class="mt-4">
            <h6 class="text-muted small text-uppercase fw-bold">Before / After Values</h6>
            <div class="row">
                <div class="col-md-6">
                    <div class="card border-danger mb-3">
                        <div class="card-header bg-danger text-white">
                            <small class="fw-bold">Before</small>
                        </div>
                        <div class="card-body">
                            @if ($auditLog->before)
                            <pre class="text-small">{{ json_encode($auditLog->before, JSON_PRETTY_PRINT) }}</pre>
                            @else
                            <span class="text-muted">—</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border-success">
                        <div class="card-header bg-success text-white">
                            <small class="fw-bold">After</small>
                        </div>
                        <div class="card-body">
                            @if ($auditLog->after)
                            <pre class="text-small">{{ json_encode($auditLog->after, JSON_PRETTY_PRINT) }}</pre>
                            @else
                            <span class="text-muted">—</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection