<?php

namespace App\Policies;

use App\Models\Meeting;
use App\Models\User;
use App\Services\AuthorizationService;

/**
 * Policy for meeting management.
 *
 * Leadership and manage_meetings users can manage all meetings. Scoped users
 * can only manage meetings for tracks they are assigned to. Org-wide meetings
 * (no track) can be managed by anyone with manage_meetings permission.
 */
class MeetingPolicy
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_meetings');
    }

    public function view(User $authUser, Meeting $meeting): bool
    {
        if ($meeting->track === null) {
            return $this->auth->canManageMeetings($authUser);
        }

        return $this->auth->canAccessTrack($authUser, $meeting->track);
    }

    public function create(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_meetings');
    }

    public function update(User $authUser, Meeting $meeting): bool
    {
        if ($meeting->track === null) {
            return $this->auth->canManageMeetings($authUser);
        }

        return $this->auth->canManageMeetings($authUser, $meeting->track);
    }

    public function delete(User $authUser, Meeting $meeting): bool
    {
        if ($meeting->track === null) {
            return $this->auth->isLeadership($authUser)
                || $authUser->hasPermissionTo('manage_meetings');
        }

        return $this->auth->isLeadership($authUser)
            || ($authUser->hasPermissionTo('manage_meetings')
                && $this->auth->canAccessTrack($authUser, $meeting->track));
    }

    public function manageAttendees(User $authUser, Meeting $meeting): bool
    {
        if ($meeting->track === null) {
            return $this->auth->canManageMeetingAttendees($authUser);
        }

        return $this->auth->canManageMeetingAttendees($authUser, $meeting->track);
    }
}
