@extends('layouts.app')

@section('title', ' | HR Member Dashboard')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">HR Member Dashboard</h5>
        <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">Back to Home</a>
    </div>
    <div class="card-body">
        <!-- Assigned Tracks -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Assigned Tracks</h6>
            </div>
            <div class="card-body">
                @if ($tracks->count())
                <div class="row">
                @foreach ($tracks as $track)
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h6 class="card-title">{{ $track->name }}</h6>
                            <p class="text-muted small">{{ $track->members->count() }} members</p>
                            <a href="{{ route('tracks.show', $track) }}" class="btn btn-sm btn-outline-primary">View Track</a>
                        </div>
                    </div>
                </div>
                @endforeach
                </div>
                @else
                <p class="text-muted text-center">No tracks assigned.</p>
                @endif
            </div>
        </div>

        <!-- Members in Assigned Tracks -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Members in Assigned Tracks ({{ $trackMembers->count() }})</h6>
            </div>
            <div class="card-body">
                @if ($trackMembers->count())
                <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Roles</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($trackMembers as $member)
                    <tr>
                        <td>{{ $member->name }}</td>
                        <td>{{ $member->email }}</td>
                        <td>
                            @foreach ($member->roles as $role)
                            <span class="badge bg-light text-dark border">{{ ucwords(str_replace('_', ' ', $role->name)) }}</span>
                            @endforeach
                        </td>
                        <td class="text-end">
                            <a href="{{ route('users.show', $member) }}" class="btn btn-sm btn-outline-secondary">View</a>
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                @else
                <p class="text-muted text-center">No members in assigned tracks.</p>
                @endif
            </div>
        </div>

        <!-- Upcoming Sessions & Attendance Tasks -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Upcoming Sessions</h6>
                    </div>
                    <div class="card-body">
                        @if ($upcomingSessions->count())
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Track</th>
                                    <th>Starts</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($upcomingSessions as $session)
                            <tr>
                                <td>{{ $session->title }}</td>
                                <td>{{ $session->track->name }}</td>
                                <td>{{ $session->starts_at->format('M d, Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('sessions.attendance', $session) }}" class="btn btn-sm btn-primary">Record Attendance</a>
                                </td>
                            </tr>
                            @endforeach
                            </tbody>
                        </table>
                        @else
                        <p class="text-muted text-center">No upcoming sessions.</p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Attendance Tasks</h6>
                    </div>
                    <div class="card-body">
                        @if ($attendanceTasks->count())
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Session</th>
                                    <th>Track</th>
                                    <th>Starts</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($attendanceTasks as $session)
                            <tr>
                                <td>{{ $session->title }}</td>
                                <td>{{ $session->track->name }}</td>
                                <td>{{ $session->starts_at->format('M d, Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('sessions.attendance', $session) }}" class="btn btn-sm btn-primary">Record Attendance</a>
                                </td>
                            </tr>
                            @endforeach
                            </tbody>
                        </table>
                        @else
                        <p class="text-muted text-center">No pending attendance tasks.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Bonuses & Minuses -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Bonuses & Minuses</h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6">
                                <div class="h4 text-success">+{{ $bonusTotal }}</div>
                                <div class="text-xs text-success">Bonuses</div>
                            </div>
                            <div class="col-6">
                                <div class="h4 text-danger">-{{ $minusTotal }}</div>
                                <div class="text-xs text-danger">Minuses</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Net Adjustment</h6>
                    </div>
                    <div class="card-body">
                        <div class="text-center">
                            <div class="h2 {{ $bonusTotal >= $minusTotal ? 'text-success' : 'text-danger' }}">
                                {{ $bonusTotal >= $minusTotal ? '+' : '' }}{{ $bonusTotal - $minusTotal }}
                            </div>
                            <div class="text-xs text-muted">Net points across assigned tracks</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Warning & Termination Request Status -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Warning Requests</h6>
                    </div>
                    <div class="card-body">
                        @if ($warningRequests->count())
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Target Member</th>
                                    <th>Track</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($warningRequests as $req)
                            <tr>
                                <td>{{ $req->targetUser->name }}</td>
                                <td>{{ $req->track->name }}</td>
                                <td>
                                    <span class="badge bg-{{ $req->status === 'approved' ? 'success' : ($req->status === 'rejected' ? 'danger' : 'warning') }}">
                                        {{ ucfirst($req->status) }}
                                    </span>
                                </td>
                                <td>{{ $req->submitted_at->format('M d, Y H:i') }}</td>
                            </tr>
                            @endforeach
                            </tbody>
                        </table>
                        @else
                        <p class="text-muted text-center">No warning requests.</p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Termination Requests</h6>
                    </div>
                    <div class="card-body">
                        @if ($terminationRequests->count())
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Target Member</th>
                                    <th>Track</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($terminationRequests as $req)
                            <tr>
                                <td>{{ $req->targetUser->name }}</td>
                                <td>{{ $req->track ? $req->track->name : 'Org-wide' }}</td>
                                <td>
                                    <span class="badge bg-{{ $req->status === 'approved' ? 'success' : ($req->status === 'rejected' ? 'danger' : 'warning') }}">
                                        {{ ucfirst($req->status) }}
                                    </span>
                                </td>
                                <td>{{ $req->submitted_at->format('M d, Y H:i') }}</td>
                            </tr>
                            @endforeach
                            </tbody>
                        </table>
                        @else
                        <p class="text-muted text-center">No termination requests.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Upcoming Meetings -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Upcoming Meetings</h6>
            </div>
            <div class="card-body">
                @if ($upcomingMeetings->count())
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Track</th>
                            <th>Starts</th>
                            <th>Organizer</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($upcomingMeetings as $meeting)
                    <tr>
                        <td>{{ $meeting->title }}</td>
                        <td>{{ $meeting->track ? $meeting->track->name : 'Org-wide' }}</td>
                        <td>{{ $meeting->starts_at->format('M d, Y H:i') }}</td>
                        <td>{{ $meeting->organizer->name }}</td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
                @else
                <p class="text-muted text-center">No upcoming meetings.</p>
                @endif
            </div>
        </div>
    </div>
</div>