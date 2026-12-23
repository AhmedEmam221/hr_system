<?php

namespace App\Policies;

use App\Models\Track;
use App\Models\TrackStaffAssignment;
use App\Models\User;
use App\Services\AuthorizationService;

/**
 * Policy for track staff assignments (board members, managers, HR members
 * responsible for a track).
 *
 * Staff assignments link a user to a track in a specific capacity. HR Managers
 * can assign HR members and board staff to tracks they can access. Leadership
 * can manage all staff assignments.
 */
class TrackStaffAssignmentPolicy
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_tracks')
            || $user->hasPermissionTo('assign_board_staff')
            || $user->hasPermissionTo('assign_hr_members');
    }

    public function view(User $authUser, TrackStaffAssignment $assignment): bool
    {
        return $this->auth->canAccessTrack(
            $authUser,
            $assignment->track
        );
    }

    public function create(User $authUser, Track $track): bool
    {
        if ($this->auth->isLeadership($authUser)) {
            return true;
        }

        if (!$this->auth->canAccessTrack($authUser, $track)) {
            return false;
        }

        return $authUser->hasPermissionTo('assign_board_staff')
            || $authUser->hasPermissionTo('assign_hr_members');
    }

    public function update(User $authUser, TrackStaffAssignment $assignment): bool
    {
        return $this->auth->canManageTrackStaff($authUser, $assignment->track)
            && ($authUser->hasPermissionTo('assign_board_staff')
                || $authUser->hasPermissionTo('assign_hr_members')
                || $this->auth->isLeadership($authUser));
    }

    public function delete(User $authUser, TrackStaffAssignment $assignment): bool
    {
        return $this->auth->canManageTrackStaff($authUser, $assignment->track)
            && ($authUser->hasPermissionTo('assign_board_staff')
                || $authUser->hasPermissionTo('assign_hr_members')
                || $this->auth->isLeadership($authUser));
    }
}
