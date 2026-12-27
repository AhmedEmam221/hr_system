<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Warning;
use App\Services\AuthorizationService;

/**
 * Policy for official warnings.
 *
 * Board members and HR Managers can manage warnings within their track
 * scope. Leadership has full access. HR Members cannot directly create
 * or finalize warnings - they submit requests instead.
 */
class WarningPolicy
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_warnings');
    }

    public function view(User $authUser, Warning $warning): bool
    {
        return $this->auth->canAccessTrack($authUser, $warning->track);
    }

    public function create(User $authUser, Warning $warning): bool
    {
        return $this->auth->canManageWarnings($authUser, $warning->track);
    }

    public function update(User $authUser, Warning $warning): bool
    {
        return $this->auth->canManageWarnings($authUser, $warning->track);
    }

    public function delete(User $authUser, Warning $warning): bool
    {
        return $this->auth->isLeadership($authUser)
            || ($authUser->hasPermissionTo('manage_warnings')
                && $this->auth->canAccessTrack($authUser, $warning->track));
    }
}
