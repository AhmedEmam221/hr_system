@extends('layouts.app')

@section('title', ' | HR Manager Dashboard')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">HR Manager Dashboard</h5>
        <a href="{{ route('home') }}" class="btn btn-outline-secondary btn-sm">Back to Home</a>
    </div>
    <div class="card-body">
        <!-- Statistic Cards -->
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-3 mb-4">
            <div class="col">
                <div class="card border-left-primary h-100">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col-auto">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Members</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalMembers }}</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-users fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border-left-success h-100">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col-auto">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Active</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $activeMembers }}</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border-left-danger h-100">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col-auto">
                                <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Inactive</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $inactiveMembers }}</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-ban fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border-left-info h-100">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col-auto">
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Tracks</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $tracks->count() }}</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-layer-group fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Approval Queue -->
        <div class="row mb-4">
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Pending Warning Requests</h6>
                    </div>
                    <div class="card-body">
                        @if ($pendingWarningRequests->count())
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Target Member</th>
                                    <th>Track</th>
                                    <th>Reason</th>
                                    <th>Submitted</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($pendingWarningRequests as $req)
                            <tr>
                                <td>{{ $req->targetUser->name }}</td>
                                <td>{{ $req->track->name }}</td>
                                <td>{{ Str::limit($req->reason, 40) }}</td>
                                <td>{{ $req->submitted_at->format('M d, Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('warning_requests.show', $req) }}" class="btn btn-sm btn-outline-primary">Review</a>
                                </td>
                            </tr>
                            @endforeach
                            </tbody>
                        </table>
                        @else
                        <p class="text-muted text-center">No pending warning requests.</p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Pending Termination Requests</h6>
                    </div>
                    <div class="card-body">
                        @if ($pendingTerminationRequests->count())
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Target Member</th>
                                    <th>Track</th>
                                    <th>Reason</th>
                                    <th>Submitted</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($pendingTerminationRequests as $req)
                            <tr>
                                <td>{{ $req->targetUser->name }}</td>
                                <td>{{ $req->track ? $req->track->name : 'Org-wide' }}</td>
                                <td>{{ Str::limit($req->reason, 40) }}</td>
                                <td>{{ $req->submitted_at->format('M d, Y H:i') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('termination_requests.show', $req) }}" class="btn btn-sm btn-outline-primary">Review</a>
                                </td>
                            </tr>
                            @endforeach
                            </tbody>
                        </table>
                        @else
                        <p class="text-muted text-center">No pending termination requests.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Warning & Termination History -->
        <div class="row mb-4">
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Warning Request History</h6>
                    </div>
                    <div class="card-body">
                        @if ($warningRequestHistory->count())
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Target Member</th>
                                    <th>Track</th>
                                    <th>Status</th>
                                    <th>Reviewer</th>
                                    <th>Decision</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($warningRequestHistory as $req)
                            <tr>
                                <td>{{ $req->targetUser->name }}</td>
                                <td>{{ $req->track->name }}</td>
                                <td>
                                    <span class="badge bg-{{ $req->status === 'approved' ? 'success' : ($req->status === 'rejected' ? 'danger' : 'warning') }}">
                                        {{ ucfirst($req->status) }}
                                    </span>
                                </td>
                                <td>{{ $req->reviewer->name ?? '—' }}</td>
                                <td>{{ $req->decision_reason ?? '—' }}</td>
                            </tr>
                            @endforeach
                            </tbody>
                        </table>
                        @else
                        <p class="text-muted text-center">No warning request history.</p>
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Termination Request History</h6>
                    </div>
                    <div class="card-body">
                        @if ($terminationRequestHistory->count())
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Target Member</th>
                                    <th>Track</th>
                                    <th>Status</th>
                                    <th>Reviewer</th>
                                    <th>Decision</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($terminationRequestHistory as $req)
                            <tr>
                                <td>{{ $req->targetUser->name }}</td>
                                <td>{{ $req->track ? $req->track->name : 'Org-wide' }}</td>
                                <td>
                                    <span class="badge bg-{{ $req->status === 'approved' ? 'success' : ($req->status === 'rejected' ? 'danger' : 'warning') }}">
                                        {{ ucfirst($req->status) }}
                                    </span>
                                </td>
                                <td>{{ $req->reviewer->name ?? '—' }}</td>
                                <td>{{ $req->decision_reason ?? '—' }}</td>
                            </tr>
                            @endforeach
                            </tbody>
                        </table>
                        @else
                        <p class="text-muted text-center">No termination request history.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- HR Member Track Assignments -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">HR Member Track Assignments</h6>
            </div>
            <div class="card-body">
                @if ($hrMemberAssignments->count())
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>HR Member</th>
                            <th>Track</th>
                            <th>Capacity</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($hrMemberAssignments as $assignment)
                    <tr>
                        <td>{{ $assignment->user->name }}</td>
                        <td>{{ $assignment->track->name }}</td>
                        <td>{{ ucwords(str_replace('_', ' ', $assignment->assignment_type)) }}</td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
                @else
                <p class="text-muted text-center">No HR member track assignments.</p>
                @endif
            </div>
        </div>

        <!-- Attendance & Adjustment Summary -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Attendance Summary</h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            @foreach (['present' => 'success', 'absent' => 'danger', 'late' => 'warning', 'excused' => 'info'] as $status => $color)
                            <div class="col-3">
                                <div class="h4 text-{{ $color }}">{{ $attendanceSummary[$status] ?? 0 }}</div>
                                <div class="text-xs text-{{ $color }}">{{ ucfirst($status) }}</div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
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