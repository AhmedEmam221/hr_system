@extends('layouts.app')

@section('title', ' | Submit Warning Request')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="card-title mb-0 fw-bold">Submit Warning Request</h5>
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

        <form action="{{ route('warning_requests.store') }}" method="POST">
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
                    <label class="form-label">Track <span class="text-danger">*</span></label>
                    <select name="track_id" class="form-select @error('track_id') is-invalid @enderror" required>
                        <option value="">Select a track</option>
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
                    <div class="form-text">Describe the behavior or incident that warrants a warning.</div>
                </div>
            </div>

            <div class="alert alert-info">
                <strong>Important:</strong> This request will be reviewed by an HR Manager. Approved requests
                become official warning records. You cannot approve your own request.
            </div>

            <div class="row mt-4">
                <div class="col-12 d-flex justify-content-between">
                    <a href="{{ route('warning_requests.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Submit Request</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection