<?php

namespace App\Policies;

use App\Models\User;
use App\Services\AuthorizationService;

/**
 * Policy for user administration.
 *
 * Leadership (BOD, Campus Director, Vice Campus Director) has full access to
 * all users. HR Managers can manage all users. Scoped roles can only act on
 * users who share at least one authorized track with them. Users can always
 * view their own profile.
 */
class UserPolicy
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    public function viewAny(User $user, $model = null): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_users')
            || $user->hasPermissionTo('view_dashboard');
    }

    public function view(User $authUser, User $user): bool
    {
        // Users can always view their own profile.
        if ($authUser->is($user)) {
            return true;
        }

        if ($this->auth->isLeadership($authUser)) {
            return true;
        }

        if ($authUser->hasPermissionTo('manage_users')) {
            return true;
        }

        // Scoped users can view users who share an authorized track.
        $authTrackIds = $this->auth->authorizedTrackIds($authUser);
        if ($authTrackIds === null || empty($authTrackIds)) {
            return false;
        }

        return $user->tracks()->whereIn('track_id', $authTrackIds)->exists();
    }

    public function create(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_users');
    }

    public function update(User $authUser, User $user): bool
    {
        // Users can update their own basic profile fields (handled separately
        // by the profile controller; this policy covers administrative edits).
        if ($authUser->is($user)) {
            return true;
        }

        if ($this->auth->isLeadership($authUser)) {
            return true;
        }

        if ($authUser->hasPermissionTo('manage_users')) {
            return $this->userInScope($authUser, $user);
        }

        return false;
    }

    public function deactivate(User $authUser, User $user): bool
    {
        // A user cannot deactivate themselves.
        if ($authUser->is($user)) {
            return false;
        }

        if ($this->auth->isLeadership($authUser)) {
            return true;
        }

        if ($authUser->hasPermissionTo('manage_users')) {
            return $this->userInScope($authUser, $user);
        }

        return false;
    }

    public function assignRoles(User $authUser, User $user): bool
    {
        // A user cannot assign roles to themselves (prevents self-escalation).
        if ($authUser->is($user)) {
            return false;
        }

        if ($this->auth->isLeadership($authUser)) {
            return true;
        }

        if ($authUser->hasPermissionTo('assign_roles')) {
            return $this->userInScope($authUser, $user);
        }

        return false;
    }

    /**
     * Determine whether the target user shares at least one authorized track
     * with the acting user.
     */
    private function userInScope(User $authUser, User $targetUser): bool
    {
        $authTrackIds = $this->auth->authorizedTrackIds($authUser);

        if ($authTrackIds === null) {
            return true;
        }

        if (empty($authTrackIds)) {
            return false;
        }

        return $targetUser->tracks()->whereIn('track_id', $authTrackIds)->exists();
    }
}
