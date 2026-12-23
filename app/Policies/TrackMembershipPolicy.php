<?php

namespace App\Policies;

use App\Models\TrackMembership;
use App\Models\User;
use App\Services\AuthorizationService;

/**
 * Policy for track memberships (member belongs to track).
 *
 * Memberships link a user to a track. Scoped staff can manage memberships for
 * tracks they are assigned to. Leadership and manage_tracks users can manage
 * all memberships.
 */
class TrackMembershipPolicy
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_tracks')
            || $user->hasPermissionTo('assign_track_members');
    }

    public function view(User $authUser, TrackMembership $membership): bool
    {
        return $this->auth->canAccessTrack(
            $authUser,
            $membership->track
        );
    }

    public function create(User $authUser, Track $track): bool
    {
        return $this->auth->canManageTrackStaff($authUser, $track)
            && ($authUser->hasPermissionTo('assign_track_members')
                || $this->auth->isLeadership($authUser));
    }

    public function update(User $authUser, TrackMembership $membership): bool
    {
        return $this->auth->canManageTrackStaff($authUser, $membership->track)
            && ($authUser->hasPermissionTo('assign_track_members')
                || $this->auth->isLeadership($authUser));
    }

    public function delete(User $authUser, TrackMembership $membership): bool
    {
        return $this->auth->canManageTrackStaff($authUser, $membership->track)
            && ($authUser->hasPermissionTo('assign_track_members')
                || $this->auth->isLeadership($authUser));
    }
}
