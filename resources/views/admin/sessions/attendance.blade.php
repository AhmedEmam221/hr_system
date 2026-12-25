@extends('layouts.app')

@section('title', ' | Record Attendance')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Record Attendance — {{ $session->title }}</h5>
        <a href="{{ route('sessions.show', $session) }}" class="btn btn-outline-secondary btn-sm">Back to Session</a>
    </div>
    <div class="card-body">
        <p class="text-muted mb-3">
            Track: <strong>{{ $session->track->name }}</strong> |
            Scheduled: {{ \Carbon\Carbon::parse($session->starts_at)->format('M d, Y H:i') }}
        </p>

        @if ($existingAttendance->count())
        <div class="mb-4">
            <h6>Existing Attendance Records ({{ $existingAttendance->count() }})</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                    <tr>
                        <th>Member</th>
                        <th class="text-center">Status</th>
                        <th>Reason</th>
                        <th>Recorded by</th>
                        <th class="text-end">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($existingAttendance as $record)
                    <tr>
                        <td>{{ $record->user->name }}</td>
                        <td class="text-center">
                            <span class="badge bg-{{ $statusColors[$record->status] ?? 'secondary' }}">
                                {{ ucfirst($record->status) }}
                            </span>
                        </td>
                        <td>{{ $record->reason ?? '—' }}</td>
                        <td>{{ $record->recorder->name }}</td>
                        <td class="text-end">
                            <form action="{{ route('sessions.attendance.update', [$session, $record]) }}"
                                  method="POST" class="d-inline">
                                @csrf @method('PATCH')
                                <div class="input-group input-group-sm">
                                    <select name="status" class="form-select form-select-sm">
                                        @foreach (['present' => 'success', 'absent' => 'danger', 'late' => 'warning', 'excused' => 'info'] as $status => $color)
                                        <option value="{{ $status }}" {{ $record->status === $status ? 'selected' : '' }}>
                                            {{ ucfirst($status) }}
                                        </option>
                                        @endforeach
                                    </select>
                                    <input type="text" name="reason" class="form-control form-control-sm"
                                        placeholder="Reason (required)" value="{{ old('reason_' . $record->id, $record->reason) }}">
                                    <button class="btn btn-outline-primary btn-sm" type="submit">
                                        <i class="bi bi-check"></i>
                                    </button>
                                </div>
                                @if ($errors->has('reason_' . $record->id))
                                <div class="invalid-feedback">{{ $errors->first('reason_' . $record->id) }}</div>
                                @endif
                            </form>
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <div class="card border-light">
            <div class="card-header bg-light">
                <h6 class="mb-0 fw-bold">Record New Attendance</h6>
            </div>
            <div class="card-body">
                <form action="{{ route('sessions.attendance.store', $session) }}" method="POST">
                    @csrf
                    @if ($trackMembers->count())
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Select Member <span class="text-danger">*</span></label>
                            <select name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                                <option value="">Select a member</option>
                                @foreach ($trackMembers as $member)
                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                                @endforeach
                            </select>
                            @error('user_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                <option value="present">Present</option>
                                <option value="absent">Absent</option>
                                <option value="late">Late</option>
                                <option value="excused">Excused</option>
                            </select>
                            @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Reason</label>
                            <input type="text" name="reason" class="form-control @error('reason') is-invalid @enderror"
                                placeholder="e.g. Medical appointment">
                            @error('reason')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-check2"></i>
                            </button>
                        </div>
                    </div>
                    @else
                    <p class="text-muted">All active members already have attendance recorded for this session.</p>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>

@php
$statusColors = [
    'present' => 'success',
    'absent' => 'danger',
    'late' => 'warning',
    'excused' => 'info',
];
@endphp

@endsection