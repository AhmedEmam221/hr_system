@extends('layouts.app')

@section('title', ' | Edit Session')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Edit Session</h5>
        <a href="{{ route('sessions.show', $session) }}" class="btn btn-outline-secondary btn-sm">Back to Session</a>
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

        <form action="{{ route('sessions.update', $session) }}" method="POST">
            @csrf @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Track <span class="text-danger">*</span></label>
                    <select name="track_id" class="form-select @error('track_id') is-invalid @enderror" required>
                        <option value="">Select a track</option>
                        @foreach ($tracks as $track)
                        <option value="{{ $track->id }}" {{ old('track_id', $session->track_id) === $track->id ? 'selected' : '' }}>
                            {{ $track->name }}
                        </option>
                        @endforeach
                    </select>
                    @error('track_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Session Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                        value="{{ old('title', $session->title) }}" required>
                    @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control @error('description') is-invalid @enderror"
                        rows="3">{{ old('description', $session->description) }}</textarea>
                    @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Start Date & Time <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="starts_at"
                        class="form-control @error('starts_at') is-invalid @enderror"
                        value="{{ old('starts_at', \Carbon\Carbon::parse($session->starts_at)->format('Y-m-d\H:i')) }}"
                        required>
                    @error('starts_at')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">End Date & Time</label>
                    <input type="datetime-local" name="ends_at"
                        class="form-control @error('ends_at') is-invalid @enderror"
                        value="{{ old('ends_at', $session->ends_at ? \Carbon\Carbon::parse($session->ends_at)->format('Y-m-d\H:i') : '') }}">
                    @error('ends_at')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Location</label>
                    <input type="text" name="location" class="form-control @error('location') is-invalid @enderror"
                        value="{{ old('location', $session->location) }}">
                    @error('location')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Meeting Link</label>
                    <input type="url" name="meeting_link" class="form-control @error('meeting_link') is-invalid @enderror"
                        value="{{ old('meeting_link', $session->meeting_link) }}">
                    @error('meeting_link')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Attendance Monitor</label>
                    <select name="attendance_monitor_id" class="form-select @error('attendance_monitor_id') is-invalid @enderror">
                        <option value="">None</option>
                        @foreach ($users as $user)
                        <option value="{{ $user->id }}" {{ old('attendance_monitor_id', $session->attendance_monitor_id) === $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
                        @endforeach
                    </select>
                    @error('attendance_monitor_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                        @foreach ($statuses as $status)
                        <option value="{{ $status }}" {{ old('status', $session->status) === $status ? 'selected' : '' }}>
                            {{ ucfirst($status) }}
                        </option>
                        @endforeach
                    </select>
                    @error('status')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-12 d-flex justify-content-between">
                    <a href="{{ route('sessions.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Update Session</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection