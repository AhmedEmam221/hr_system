@extends('layouts.app')

@section('title', ' | Meeting: {{ $meeting->title }}')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">{{ $meeting->title }}</h5>
        @can('update', $meeting)
        <a href="{{ route('meetings.edit', $meeting) }}" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil"></i> Edit
        </a>
        @endcan
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <p class="mb-1"><strong>Track:</strong>
                    {{ $meeting->track ? $meeting->track->name : 'Organization-wide' }}
                </p>
                <p class="mb-1"><strong>Organizer:</strong> {{ $meeting->organizer->name }}</p>
                <p class="mb-1"><strong>Status:</strong>
                    <span class="badge bg-{{ $meetingStatusColors[$meeting->status] ?? 'secondary' }} text-white">
                        {{ ucfirst($meeting->status) }}
                    </span>
                </p>
            </div>
            <div class="col-md-4">
                <p class="mb-1"><strong>Starts:</strong>
                    {{ \Carbon\Carbon::parse($meeting->starts_at)->format('M d, Y H:i') }}</p>
                <p class="mb-1"><strong>Ends:</strong>
                    {{ $meeting->ends_at ? \Carbon\Carbon::parse($meeting->ends_at)->format('M d, Y H:i') : '—' }}</p>
                <p class="mb-1"><strong>Location:</strong> {{ $meeting->location ?? '—' }}</p>
                <p class="mb-1"><strong>Meeting Link:</strong>
                    {{ $meeting->meeting_link ? '<a href="'.$meeting->meeting_link.'" target="_blank">'.$meeting->meeting_link.'</a>' : '—' }}
                </p>
            </div>
            <div class="col-md-4">
                <p class="mb-1"><strong>Attendees:</strong> {{ $meeting->attendees->count() }}</p>
                <p class="mb-1"><strong>Attended:</strong>
                    {{ $meeting->attendeesAttended->count() }}
                </p>
            </div>
        </div>

        @if ($meeting->description)
        <div class="mt-3">
            <strong>Description:</strong>
            <p>{{ $meeting->description }}</p>
        </div>
        @endif

        @if ($meeting->agenda)
        <div class="mt-3">
            <strong>Agenda:</strong>
            <p>{{ $meeting->agenda }}</p>
        </div>
        @endif

        @if ($meeting->notes)
        <div class="mt-3">
            <strong>Notes:</strong>
            <p>{{ $meeting->notes }}</p>
        </div>
        @endif

        @if ($meeting->outcome)
        <div class="mt-3">
            <strong>Outcome:</strong>
            <p>{{ $meeting->outcome }}</p>
        </div>
        @endif

        @if ($meeting->follow_up_actions)
        <div class="mt-3">
            <strong>Follow-up Actions:</strong>
            <p>{{ $meeting->follow_up_actions }}</p>
        </div>
        @endif
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="card-title mb-0 fw-bold">Attendees ({{ $meeting->attendees->count() }})</h6>
            </div>
            <div class="card-body">
                @if ($meeting->attendees->count())
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                        <tr>
                            <th>Attendee</th>
                            <th class="text-center">Status</th>
                            <th>Responded At</th>
                            <th class="text-end">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach ($meeting->attendees as $attendee)
                        <tr>
                            <td>{{ $attendee->user->name }}</td>
                            <td class="text-center">
                                <span class="badge bg-{{ $attendeeStatusColor($attendee->status) }}">
                                    {{ ucfirst($attendee->status) }}
                                </span>
                            </td>
                            <td>{{ $attendee->responded_at ? $attendee->responded_at->format('M d, Y H:i') : '—' }}</td>
                            <td class="text-end">
                                @can('update', $attendee)
                                <form action="{{ route('meetings.attendees.update', [$meeting, $attendee]) }}"
                                      method="POST" class="d-inline">
                                    @csrf @method('PATCH')
                                    <select name="status" class="form-select form-select-sm"
                                        onchange="this.form.submit()">
                                        @foreach (['invited' => 'Invited', 'attended' => 'Attended', 'absent' => 'Absent', 'excused' => 'Excused'] as $status => $label)
                                        <option value="{{ $status }}" {{ $attendee->status === $status ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                        @endforeach
                                    </select>
                                </form>
                                @can('delete', $attendee)
                                <form action="{{ route('meetings.attendees.destroy', [$meeting, $attendee]) }}"
                                      method="POST" class="d-inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm"
                                        onclick="return confirm('Remove this attendee?')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                                @endcan
                                @endcan
                            </td>
                        </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="empty-state py-4">
                    <p class="text-muted">No attendees yet.</p>
                </div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h6 class="card-title mb-0 fw-bold">Add Attendee</h6>
            </div>
            <div class="card-body">
                @can('manageAttendees', $meeting)
                <form action="{{ route('meetings.attendees.store', $meeting) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Select Attendee <span class="text-danger">*</span></label>
                        <select name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                            <option value="">Select a user</option>
                            @foreach ($users as $user)
                            @php
                            $alreadyAttendee = $meeting->attendees->contains('user_id', $user->id);
                            @endphp
                            <option value="{{ $user->id }}" {{ $alreadyAttendee ? 'disabled' : '' }}>
                                {{ $user->name }} {{ $alreadyAttendee ? '(already added)' : '' }}
                            </option>
                            @endforeach
                        </select>
                        @error('user_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="invited">Invited</option>
                            <option value="attended">Attended</option>
                            <option value="absent">Absent</option>
                            <option value="excused">Excused</option>
                        </select>
                    </div>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Add Attendee</button>
                    </div>
                </form>
                @else
                <div class="alert alert-info">
                    You don't have permission to manage attendees for this meeting.
                </div>
                @endcan
            </div>
        </div>
    </div>
</div>

@php
$meetingStatusColors = [
    'scheduled' => 'primary',
    'ongoing' => 'warning',
    'completed' => 'success',
    'cancelled' => 'secondary',
];
$attendeeStatusColors = [
    'invited' => 'secondary',
    'attended' => 'success',
    'absent' => 'danger',
    'excused' => 'info',
];
@endphp

@endsection