<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Meeting;
use App\Models\MemberAdjustment;
use App\Models\Session;
use App\Models\TerminationRequest;
use App\Models\Track;
use App\Models\User;
use App\Models\Warning;
use App\Models\WarningRequest;
use App\Services\AuthorizationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Dashboard controller - role-tailored dashboards.
 *
 * Each dashboard method returns statistics and data scoped to the current
 * user's effective permissions and track assignments.
 */
class DashboardController extends Controller
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    /**
     * Route to the appropriate dashboard based on the user's effective role.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($this->auth->isLeadership($user)) {
            return $this->leadership($request);
        }

        if ($user->hasPermissionTo('manage_termination_requests')
            || $user->hasPermissionTo('manage_warnings')
            || $user->hasPermissionTo('manage_users')) {
            return $this->hrManager($request);
        }

        if ($user->hasPermissionTo('manage_meetings')
            || $user->hasPermissionTo('manage_adjustments')
            || $user->hasPermissionTo('record_attendance')) {
            return $this->board($request);
        }

        return $this->hrMember($request);
    }

    /**
     * Leadership dashboard - full access to all data.
     */
    public function leadership(Request $request)
    {
        $user = $request->user();

        $totalMembers = User::whereNotIn('id', [])->count();
        $activeMembers = User::where('is_active', true)->count();
        $inactiveMembers = User::where('is_active', false)->count();

        $membersByTrack = Track::withCount('members')->get();

        $upcomingSessions = Session::upcoming()->limit(5)->get();

        $attendanceSummary = Session::attendanceSummaryStats();

        $bonusTotal = MemberAdjustment::bonus()->sum('points');
        $minusTotal = MemberAdjustment::minus()->sum('points');

        $pendingWarningRequests = WarningRequest::where('status', 'pending')->count();
        $pendingTerminationRequests = TerminationRequest::where('status', 'pending')->count();

        $upcomingMeetings = Meeting::upcoming()->limit(5)->get();

        $recentAuditEvents = \App\Models\AuditLog::latest()->limit(10)->get();

        return view('admin.dashboard.leadership', compact(
            'totalMembers', 'activeMembers', 'inactiveMembers',
            'membersByTrack', 'upcomingSessions', 'attendanceSummary',
            'bonusTotal', 'minusTotal',
            'pendingWarningRequests', 'pendingTerminationRequests',
            'upcomingMeetings', 'recentAuditEvents'
        ));
    }

    /**
     * HR Manager dashboard - all members and tracks, pending approval queue.
     */
    public function hrManager(Request $request)
    {
        $user = $request->user();

        $totalMembers = User::count();
        $activeMembers = User::where('is_active', true)->count();
        $inactiveMembers = User::where('is_active', false)->count();

        $tracks = Track::withCount('members')->get();

        $pendingWarningRequests = WarningRequest::where('status', 'pending')
            ->with(['targetUser', 'track', 'submitter'])
            ->latest()
            ->get();

        $pendingTerminationRequests = TerminationRequest::where('status', 'pending')
            ->with(['targetUser', 'track', 'submitter'])
            ->latest()
            ->get();

        $warningRequestHistory = WarningRequest::where('status', '!=', 'pending')
            ->with(['targetUser', 'track', 'submitter', 'reviewer'])
            ->latest()
            ->limit(10)
            ->get();

        $terminationRequestHistory = TerminationRequest::where('status', '!=', 'pending')
            ->with(['targetUser', 'track', 'submitter', 'reviewer'])
            ->latest()
            ->limit(10)
            ->get();

        $hrMemberAssignments = \App\Models\TrackStaffAssignment::where('assignment_type', 'hr_member')
            ->with(['user', 'track'])
            ->get();

        $attendanceSummary = Session::attendanceSummaryStats();

        $bonusTotal = MemberAdjustment::bonus()->sum('points');
        $minusTotal = MemberAdjustment::minus()->sum('points');

        $upcomingMeetings = Meeting::upcoming()->limit(5)->get();

        return view('admin.dashboard.hr-manager', compact(
            'totalMembers', 'activeMembers', 'inactiveMembers',
            'tracks', 'pendingWarningRequests', 'pendingTerminationRequests',
            'warningRequestHistory', 'terminationRequestHistory',
            'hrMemberAssignments', 'attendanceSummary',
            'bonusTotal', 'minusTotal', 'upcomingMeetings'
        ));
    }

    /**
     * HR Member dashboard - assigned tracks and members.
     */
    public function hrMember(Request $request)
    {
        $user = $request->user();

        $trackIds = $user->staffTrackIds(['hr_member']);
        $tracks = Track::whereIn('id', $trackIds)->withCount('members')->get();

        $trackMembers = User::whereHas('trackMemberships', function ($q) use ($trackIds) {
            $q->whereIn('track_id', $trackIds);
        })->where('is_active', true)->get();

        $upcomingSessions = Session::whereIn('track_id', $trackIds)
            ->upcoming()
            ->limit(5)
            ->get();

        $attendanceTasks = Session::whereIn('track_id', $trackIds)
            ->where('status', 'in_progress')
            ->get();

        $bonusTotal = MemberAdjustment::whereIn('track_id', $trackIds)
            ->bonus()->sum('points');
        $minusTotal = MemberAdjustment::whereIn('track_id', $trackIds)
            ->minus()->sum('points');

        $warningRequests = WarningRequest::whereIn('track_id', $trackIds)
            ->latest()
            ->limit(5)
            ->get();

        $terminationRequests = TerminationRequest::whereIn('track_id', $trackIds)
            ->latest()
            ->limit(5)
            ->get();

        $upcomingMeetings = Meeting::whereIn('track_id', $trackIds)
            ->orWhereNull('track_id')
            ->upcoming()
            ->limit(5)
            ->get();

        return view('admin.dashboard.hr-member', compact(
            'tracks', 'trackMembers', 'upcomingSessions', 'attendanceTasks',
            'bonusTotal', 'minusTotal', 'warningRequests',
            'terminationRequests', 'upcomingMeetings'
        ));
    }

    /**
     * Board dashboard - assigned tracks and authorized members.
     */
    public function board(Request $request)
    {
        $user = $request->user();

        $trackIds = $user->staffTrackIds([
            'technical_high_board', 'operational_high_board',
            'technical_board', 'operational_board_manager', 'operational_board_vice_manager',
        ]);
        $tracks = Track::whereIn('id', $trackIds)->withCount('members')->get();

        $authorizedMembers = User::whereHas('trackMemberships', function ($q) use ($trackIds) {
            $q->whereIn('track_id', $trackIds);
        })->where('is_active', true)->get();

        $sessions = Session::whereIn('track_id', $trackIds)
            ->latest()
            ->limit(5)
            ->get();

        $attendanceSummary = Session::whereIn('track_id', $trackIds)
            ->attendanceSummary();

        $bonusTotal = MemberAdjustment::whereIn('track_id', $trackIds)
            ->bonus()->sum('points');
        $minusTotal = MemberAdjustment::whereIn('track_id', $trackIds)
            ->minus()->sum('points');

        $warnings = Warning::whereIn('track_id', $trackIds)
            ->latest()
            ->limit(5)
            ->get();

        $terminationRequests = TerminationRequest::whereIn('track_id', $trackIds)
            ->latest()
            ->limit(5)
            ->get();

        $upcomingMeetings = Meeting::whereIn('track_id', $trackIds)
            ->orWhereNull('track_id')
            ->upcoming()
            ->limit(5)
            ->get();

        return view('admin.dashboard.board', compact(
            'tracks', 'authorizedMembers', 'sessions', 'attendanceSummary',
            'bonusTotal', 'minusTotal', 'warnings',
            'terminationRequests', 'upcomingMeetings'
        ));
    }
}
