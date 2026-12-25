<?php

namespace App\Policies;

use App\Models\Session;
use App\Models\User;
use App\Services\AuthorizationService;

/**
 * Policy for session management.
 *
 * Leadership and manage_sessions users can administer all sessions.
 * Scoped users (board members, managers, HR members) can only manage
 * sessions for tracks they are assigned to.
 */
class SessionPolicy
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('view_sessions');
    }

    public function view(User $authUser, Session $session): bool
    {
        return $this->auth->canAccessTrack($authUser, $session->track);
    }

    public function create(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_sessions');
    }

    public function update(User $authUser, Session $session): bool
    {
        return $this->auth->isLeadership($authUser)
            || ($authUser->hasPermissionTo('manage_sessions')
                && $this->auth->canAccessTrack($authUser, $session->track));
    }

    public function delete(User $authUser, Session $session): bool
    {
        return $this->auth->isLeadership($authUser)
            || ($authUser->hasPermissionTo('manage_sessions')
                && $this->auth->canAccessTrack($authUser, $session->track));
    }

    public function recordAttendance(User $authUser, Session $session): bool
    {
        return $this->auth->canRecordAttendance($authUser, $session->track);
    }
}
