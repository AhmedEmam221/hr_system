@extends('layouts.app')

@section('title', ' | Leadership Dashboard')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold">Leadership Dashboard</h5>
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
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Active Members</div>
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
                                <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Inactive Members</div>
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
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $membersByTrack->count() }}</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-layer-group fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Members by Track Chart -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Members by Track</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="membersByTrackChart"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Bonuses vs Minuses</h6>
                    </div>
                    <div class="card-body">
                        <canvas id="adjustmentsChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Upcoming Sessions & Meetings -->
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
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($upcomingSessions as $session)
                            <tr>
                                <td>{{ $session->title }}</td>
                                <td>{{ $session->track->name }}</td>
                                <td>{{ $session->starts_at->format('M d, Y H:i') }}</td>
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
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($upcomingMeetings as $meeting)
                            <tr>
                                <td>{{ $meeting->title }}</td>
                                <td>{{ $meeting->track ? $meeting->track->name : 'Org-wide' }}</td>
                                <td>{{ $meeting->starts_at->format('M d, Y H:i') }}</td>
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

        <!-- Pending Requests & Recent Audit -->
        <div class="row">
            <div class="col-md-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Pending Requests</h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6">
                                <div class="h4 text-warning">{{ $pendingWarningRequests }}</div>
                                <div class="text-xs text-warning">Pending Warning Requests</div>
                            </div>
                            <div class="col-6">
                                <div class="h4 text-danger">{{ $pendingTerminationRequests }}</div>
                                <div class="text-xs text-danger">Pending Termination Requests</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Recent Audit Events</h6>
                    </div>
                    <div class="card-body">
                        @if ($recentAuditEvents->count())
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Actor</th>
                                    <th>Action</th>
                                    <th>Entity</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                            @foreach ($recentAuditEvents as $audit)
                            <tr>
                                <td>{{ $audit->actor->name ?? 'System' }}</td>
                                <td>{{ $audit->action }}</td>
                                <td>{{ $audit->entity_type }}</td>
                                <td>{{ $audit->created_at->format('M d, Y H:i') }}</td>
                            </tr>
                            @endforeach
                            </tbody>
                        </table>
                        @else
                        <p class="text-muted text-center">No recent audit events.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Members by Track Chart
    const ctxMembers = document.getElementById('membersByTrackChart').getContext('2d');
    new Chart(ctxMembers, {
        type: 'bar',
        data: {
            labels: @json($membersByTrack->pluck('name')),
            datasets: [{
                label: 'Members',
                data: @json($membersByTrack->pluck('members_count')),
                backgroundColor: 'rgba(54, 162, 235, 0.6)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // Adjustments Chart
    const ctxAdj = document.getElementById('adjustmentsChart').getContext('2d');
    new Chart(ctxAdj, {
        type: 'doughnut',
        data: {
            labels: ['Bonuses', 'Minuses'],
            datasets: [{
                data: [{{ $bonusTotal }}, {{ $minusTotal }}],
                backgroundColor: ['rgba(40, 167, 69, 0.6)', 'rgba(220, 53, 69, 0.6)'],
                borderColor: ['rgba(40, 167, 69, 1)', 'rgba(220, 53, 69, 1)'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'Bonus vs Minus Points'
                }
            }
        }
    });
</script>
@endpush