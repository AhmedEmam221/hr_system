<?php

namespace App\Policies;

use App\Models\MemberAdjustment;
use App\Models\User;
use App\Services\AuthorizationService;

/**
 * Policy for member adjustments (bonuses and minuses).
 *
 * Leadership can manage all adjustments. HR Managers can manage all
 * adjustments. Scoped users can only manage adjustments for tracks they
 * are assigned to.
 */
class MemberAdjustmentPolicy
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_adjustments');
    }

    public function view(User $authUser, MemberAdjustment $adjustment): bool
    {
        return $this->auth->canAccessTrack($authUser, $adjustment->track);
    }

    public function create(User $authUser, ?MemberAdjustment $adjustment = null): bool
    {
        if ($adjustment === null) {
            return $this->auth->isLeadership($authUser)
                || $authUser->hasPermissionTo('manage_adjustments');
        }

        return $this->auth->canManageAdjustments($authUser, $adjustment->track);
    }

    public function update(User $authUser, MemberAdjustment $adjustment): bool
    {
        return $this->auth->canManageAdjustments($authUser, $adjustment->track);
    }

    public function delete(User $authUser, MemberAdjustment $adjustment): bool
    {
        return $this->auth->isLeadership($authUser)
            || ($authUser->hasPermissionTo('manage_adjustments')
                && $this->auth->canAccessTrack($authUser, $adjustment->track));
    }

    public function reverse(User $authUser, MemberAdjustment $adjustment): bool
    {
        return $this->auth->canManageAdjustments($authUser, $adjustment->track);
    }
}
