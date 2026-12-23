<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Track;
use App\Models\TrackMembership;
use App\Models\TrackStaffAssignment;
use App\Models\User;
use App\Services\AuthorizationService;
use Illuminate\Http\Request;

/**
 * Track assignment controller.
 *
 * Manages track memberships (member belongs to track) and staff assignments
 * (user is responsible for a track in a given capacity).
 *
 * Leadership and users with assign_track_members / assign_hr_members /
 * assign_board_staff permissions can manage assignments for tracks they can
 * access.
 */
class TrackAssignmentController extends Controller
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    /**
     * Display track membership management for a track.
     */
    public function memberships(Request $request, Track $track)
    {
        $this->authorize('assignMembers', $track);

        $track->load('members.roles');

        $availableUsers = User::whereDoesntHave('trackMemberships', function ($q) use ($track) {
            $q->where('track_id', $track->id);
        })->orderBy('name')->get();

        return view('admin.assignments.memberships', compact('track', 'availableUsers'));
    }

    /**
     * Add a member to a track.
     */
    public function attachMember(Request $request, Track $track)
    {
        $this->authorize('assignMembers', $track);

        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        TrackMembership::firstOrCreate([
            'user_id' => $request->user_id,
            'track_id' => $track->id,
        ]);

        return back()->with('success', 'Member added to track.');
    }

    /**
     * Remove a member from a track (historical records preserved).
     */
    public function detachMember(Request $request, Track $track, User $user)
    {
        $this->authorize('assignMembers', $track);

        TrackMembership::where('user_id', $user->id)
            ->where('track_id', $track->id)
            ->delete();

        return back()->with('success', 'Member removed from track. Historical records are preserved.');
    }

    /**
     * Display staff assignment management for a track.
     */
    public function staff(Request $request, Track $track)
    {
        $this->authorize('assignStaff', $track);

        $track->load('staffAssignments.user');

        $capacities = [
            'technical_high_board' => 'Technical High Board',
            'operational_high_board' => 'Operational High Board',
            'technical_board' => 'Technical Board / Instructor',
            'operational_board_manager' => 'Operational Board / Manager',
            'operational_board_vice_manager' => 'Operational Board / Vice Manager',
            'hr_member' => 'HR Member',
        ];

        $availableUsers = User::whereDoesntHave('trackStaffAssignments', function ($q) use ($track) {
            $q->where('track_id', $track->id);
        })->orderBy('name')->get();

        return view('admin.assignments.staff', compact('track', 'capacities', 'availableUsers'));
    }

    /**
     * Assign a user as staff for a track in a given capacity.
     */
    public function attachStaff(Request $request, Track $track)
    {
        $this->authorize('assignStaff', $track);

        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'assignment_type' => ['required', 'string', 'in:technical_high_board,operational_high_board,technical_board,operational_board_manager,operational_board_vice_manager,hr_member'],
        ]);

        TrackStaffAssignment::firstOrCreate([
            'user_id' => $request->user_id,
            'track_id' => $track->id,
            'assignment_type' => $request->assignment_type,
        ]);

        return back()->with('success', 'Staff assignment created.');
    }

    /**
     * Remove a staff assignment.
     */
    public function detachStaff(Request $request, Track $track, TrackStaffAssignment $assignment)
    {
        $this->authorize('assignStaff', $track);

        $assignment->delete();

        return back()->with('success', 'Staff assignment removed.');
    }
}
