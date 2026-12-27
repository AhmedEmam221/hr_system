@extends('layouts.app')

@section('title', ' | Submit Termination Request')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="card-title mb-0 fw-bold">Submit Termination Request</h5>
    </div>
    <div class="card-body">
        @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form action="{{ route('termination_requests.store') }}" method="POST">
            @csrf

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Target Member <span class="text-danger">*</span></label>
                    <select name="target_user_id" class="form-select @error('target_user_id') is-invalid @enderror" required>
                        <option value="">Select a member</option>
                        @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                    @error('target_user_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Track</label>
                    <select name="track_id" class="form-select @error('track_id') is-invalid @enderror">
                        <option value="">Organization-wide</option>
                        @foreach ($tracks as $track)
                        <option value="{{ $track->id }}">{{ $track->name }}</option>
                        @endforeach
                    </select>
                    @error('track_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Reason <span class="text-danger">*</span></label>
                    <textarea name="reason" class="form-control @error('reason') is-invalid @enderror"
                        rows="4" required></textarea>
                    @error('reason')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Evidence Summary</label>
                    <textarea name="evidence_summary" class="form-control @error('evidence_summary') is-invalid @enderror"
                        rows="3"></textarea>
                    @error('evidence_summary')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Requested Effective Date</label>
                    <input type="date" name="requested_effective_date" class="form-control @error('requested_effective_date') is-invalid @enderror">
                    @error('requested_effective_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="alert alert-warning">
                <strong>Important:</strong> Termination requests require HR Manager approval. The member will
                <strong>not</strong> be deactivated immediately upon submission. Termination is applied only at
                the approved effective time. You cannot approve your own request.
            </div>

            <div class="row mt-4">
                <div class="col-12 d-flex justify-content-between">
                    <a href="{{ route('termination_requests.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection