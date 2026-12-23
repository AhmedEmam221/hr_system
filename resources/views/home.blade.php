@extends('layouts.app')

@section('title', ' | Dashboard')

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <h1 class="card-title fw-bold mb-1">Welcome, {{ auth()->user()->name }}</h1>
        <p class="text-muted mb-3">HR Management System — Phase 1 foundation</p>

        <div class="row">
            <div class="col-md-4">
                <div class="card border-light mb-3">
                    <div class="card-body">
                        <h6 class="card-title text-muted text-uppercase small">Your account</h6>
                        <p class="fw-bold">{{ auth()->user()->name }}</p>
                        <p class="text-muted">{{ auth()->user()->email }}</p>
                        <span class="badge bg-{{ auth()->user()->isActive() ? 'success' : 'danger' }} mb-2">
                            {{ auth()->user()->isActive() ? 'Active' : 'Deactivated' }}
                        </span>
                        <span class="badge bg-info text-dark">@php echo implode(', ', auth()->user()->roleNames()); @endphp</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-info">
            <ul class="mb-0">
                <li>Use <code>php artisan hr:bootstrap</code> to create the first administrator account if none exists.</li>
                <li>User administration, track management, and role-based menus are delivered in Phase 2.</li>
                <li>Attendance, adjustments, warnings, terminations, meetings, and audit logging follow in Phases 3-5.</li>
            </ul>
        </div>
    </div>
</div>
@endsection
