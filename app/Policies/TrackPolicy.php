<?php

namespace App\Policies;

use App\Models\Track;
use App\Models\User;
use App\Services\AuthorizationService;

/**
 * Policy for track administration.
 *
 * Leadership and users with manage_tracks can administer all tracks. Scoped
 * users (board members, managers, HR members) can only administer tracks they
 * are explicitly assigned to via track_staff_assignments or track_memberships.
 */
class TrackPolicy
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_tracks')
            || $user->hasPermissionTo('view_dashboard');
    }

    public function view(User $authUser, Track $track): bool
    {
        return $this->auth->canAccessTrack($authUser, $track);
    }

    public function create(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_tracks');
    }

    public function update(User $authUser, Track $track): bool
    {
        return $this->auth->isLeadership($authUser)
            || ($authUser->hasPermissionTo('manage_tracks')
                && $this->auth->canAccessTrack($authUser, $track));
    }

    public function delete(User $authUser, Track $track): bool
    {
        return $this->auth->isLeadership($authUser)
            || ($authUser->hasPermissionTo('manage_tracks')
                && $this->auth->canAccessTrack($authUser, $track));
    }

    public function assignMembers(User $authUser, Track $track): bool
    {
        return $this->auth->canManageTrackStaff($authUser, $track)
            && ($authUser->hasPermissionTo('assign_track_members')
                || $this->auth->isLeadership($authUser));
    }

    public function assignStaff(User $authUser, Track $track): bool
    {
        return $this->auth->canManageTrackStaff($authUser, $track)
            && ($authUser->hasPermissionTo('assign_board_staff')
                || $authUser->hasPermissionTo('assign_hr_members')
                || $this->auth->isLeadership($authUser));
    }
}
