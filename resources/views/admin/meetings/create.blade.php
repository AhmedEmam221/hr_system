@extends('layouts.app')

@section('title', ' | Create Meeting')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="card-title mb-0 fw-bold">Create Meeting</h5>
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

        <form action="{{ route('meetings.store') }}" method="POST">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Meeting Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                        value="{{ old('title') }}" required>
                    @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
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
                    <div class="form-text">Leave blank for an organization-wide meeting.</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control @error('description') is-invalid @enderror"
                        rows="3">{{ old('description') }}</textarea>
                    @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Start Date & Time <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="starts_at" class="form-control @error('starts_at') is-invalid @enderror"
                        value="{{ old('starts_at') }}" required>
                    @error('starts_at')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">End Date & Time</label>
                    <input type="datetime-local" name="ends_at" class="form-control @error('ends_at') is-invalid @enderror"
                        value="{{ old('ends_at') }}">
                    @error('ends_at')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Location</label>
                    <input type="text" name="location" class="form-control @error('location') is-invalid @enderror"
                        value="{{ old('location') }}" placeholder="e.g. Conference Room A">
                    @error('location')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Meeting Link</label>
                    <input type="url" name="meeting_link" class="form-control @error('meeting_link') is-invalid @enderror"
                        value="{{ old('meeting_link') }}" placeholder="https://meet.example.com/...">
                    @error('meeting_link')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Organizer <span class="text-danger">*</span></label>
                    <select name="organizer_id" class="form-select @error('organizer_id') is-invalid @enderror" required>
                        <option value="">Select an organizer</option>
                        @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                    @error('organizer_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                        @foreach ($statuses as $status)
                        <option value="{{ $status }}" {{ old('status', 'scheduled') === $status ? 'selected' : '' }}>
                            {{ ucfirst($status) }}
                        </option>
                        @endforeach
                    </select>
                    @error('status')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Agenda</label>
                    <textarea name="agenda" class="form-control @error('agenda') is-invalid @enderror"
                        rows="3">{{ old('agenda') }}</textarea>
                    @error('agenda')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-12 d-flex justify-content-between">
                    <a href="{{ route('meetings.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Create Meeting</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection