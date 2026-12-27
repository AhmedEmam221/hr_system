<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WarningRequest;
use App\Services\AuthorizationService;

/**
 * Policy for warning requests.
 *
 * HR Members submit warning requests for tracks they are assigned to.
 * Board members and HR Managers can manage warning requests within their
 * scope. Leadership has full access.
 */
class WarningRequestPolicy
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_warnings')
            || $user->hasPermissionTo('submit_warning_request');
    }

    public function view(User $authUser, WarningRequest $request): bool
    {
        return $this->auth->canAccessTrack($authUser, $request->track);
    }

    public function create(User $authUser, ?WarningRequest $request = null): bool
    {
        if ($request === null) {
            return $this->auth->isLeadership($authUser)
                || $authUser->hasPermissionTo('submit_warning_request');
        }

        return $this->auth->canSubmitDisciplinaryRequest($authUser, $request->track, 'warning');
    }

    public function update(User $authUser, WarningRequest $request): bool
    {
        // Only the submitter can update their own pending request
        if ($authUser->is($request->submittedBy())
            && $request->status === WarningRequest::STATUS_PENDING) {
            return true;
        }

        // HR Managers and leadership can review/update any request in their scope
        return $this->auth->canManageWarnings($authUser, $request->track);
    }

    public function delete(User $authUser, WarningRequest $request): bool
    {
        return $this->auth->isLeadership($authUser)
            || ($authUser->hasPermissionTo('manage_warnings')
                && $this->auth->canAccessTrack($authUser, $request->track));
    }

    public function review(User $authUser, WarningRequest $request): bool
    {
        // Self-approval prevention is enforced in the service layer
        // to return session errors instead of a 403.
        return $this->auth->canApproveRequest($authUser, $request->submitter)
            && $this->auth->canManageWarnings($authUser, $request->track);
    }

    public function approve(User $authUser, WarningRequest $request): bool
    {
        return $this->review($authUser, $request);
    }

    public function reject(User $authUser, WarningRequest $request): bool
    {
        return $this->review($authUser, $request);
    }
}
