@extends('layouts.app')

@section('title', ' | Edit Meeting')

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Edit Meeting</h5>
        <a href="{{ route('meetings.show', $meeting) }}" class="btn btn-outline-secondary btn-sm">Back to Meeting</a>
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

        <form action="{{ route('meetings.update', $meeting) }}" method="POST">
            @csrf @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Meeting Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                        value="{{ old('title', $meeting->title) }}" required>
                    @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Track</label>
                    <select name="track_id" class="form-select @error('track_id') is-invalid @enderror">
                        <option value="">Organization-wide</option>
                        @foreach ($tracks as $track)
                        <option value="{{ $track->id }}" {{ old('track_id', $meeting->track_id) === $track->id ? 'selected' : '' }}>
                            {{ $track->name }}
                        </option>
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
                        rows="3">{{ old('description', $meeting->description) }}</textarea>
                    @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Start Date & Time <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="starts_at"
                        class="form-control @error('starts_at') is-invalid @enderror"
                        value="{{ old('starts_at', \Carbon\Carbon::parse($meeting->starts_at)->format('Y-m-d\H:i')) }}"
                        required>
                    @error('starts_at')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">End Date & Time</label>
                    <input type="datetime-local" name="ends_at"
                        class="form-control @error('ends_at') is-invalid @enderror"
                        value="{{ old('ends_at', $meeting->ends_at ? \Carbon\Carbon::parse($meeting->ends_at)->format('Y-m-d\H:i') : '') }}">
                    @error('ends_at')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Location</label>
                    <input type="text" name="location" class="form-control @error('location') is-invalid @enderror"
                        value="{{ old('location', $meeting->location) }}">
                    @error('location')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Meeting Link</label>
                    <input type="url" name="meeting_link" class="form-control @error('meeting_link') is-invalid @enderror"
                        value="{{ old('meeting_link', $meeting->meeting_link) }}">
                    @error('meeting_link')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label">Organizer <span class="text-danger">*</span></label>
                    <select name="organizer_id" class="form-select @error('organizer_id') is-invalid @enderror" required>
                        <option value="">Select an organizer</option>
                        @foreach ($users as $user)
                        <option value="{{ $user->id }}" {{ old('organizer_id', $meeting->organizer_id) === $user->id ? 'selected' : '' }}>
                            {{ $user->name }}
                        </option>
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
                        <option value="{{ $status }}" {{ old('status', $meeting->status) === $status ? 'selected' : '' }}>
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
                        rows="3">{{ old('agenda', $meeting->agenda) }}</textarea>
                    @error('agenda')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control @error('notes') is-invalid @enderror"
                        rows="3">{{ old('notes', $meeting->notes) }}</textarea>
                    @error('notes')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Outcome</label>
                    <textarea name="outcome" class="form-control @error('outcome') is-invalid @enderror"
                        rows="3">{{ old('outcome', $meeting->outcome) }}</textarea>
                    @error('outcome')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Follow-up Actions</label>
                    <textarea name="follow_up_actions" class="form-control @error('follow_up_actions') is-invalid @enderror"
                        rows="3">{{ old('follow_up_actions', $meeting->follow_up_actions) }}</textarea>
                    @error('follow_up_actions')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-12 d-flex justify-content-between">
                    <a href="{{ route('meetings.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Update Meeting</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection