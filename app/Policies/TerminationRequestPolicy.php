<?php

namespace App\Policies;

use App\Models\TerminationRequest;
use App\Models\User;
use App\Services\AuthorizationService;

/**
 * Policy for termination requests.
 *
 * Authorized board members and HR Members can submit termination requests
 * for tracks they are assigned to. HR Managers and leadership can review,
 * approve, or reject requests. Self-approval is prohibited by default.
 */
class TerminationRequestPolicy
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_termination_requests')
            || $user->hasPermissionTo('submit_termination_request');
    }

    public function view(User $authUser, TerminationRequest $request): bool
    {
        return $request->track === null
            || $this->auth->canAccessTrack($authUser, $request->track);
    }

    public function create(User $authUser, ?TerminationRequest $request = null): bool
    {
        if ($request === null || $request->track === null) {
            return $this->auth->isLeadership($authUser)
                || $authUser->hasPermissionTo('submit_termination_request');
        }

        return $this->auth->canSubmitDisciplinaryRequest($authUser, $request->track, 'termination');
    }

    public function update(User $authUser, TerminationRequest $request): bool
    {
        // Only the submitter can update their own pending request
        if ($authUser->is($request->submittedBy())
            && $request->status === TerminationRequest::STATUS_PENDING) {
            return true;
        }

        return $this->auth->canManageTerminationRequests($authUser, $request->track);
    }

    public function delete(User $authUser, TerminationRequest $request): bool
    {
        return $this->auth->isLeadership($authUser)
            || ($authUser->hasPermissionTo('manage_termination_requests')
                && ($request->track === null
                    || $this->auth->canAccessTrack($authUser, $request->track)));
    }

    public function review(User $authUser, TerminationRequest $request): bool
    {
        // Self-approval prevention is enforced in the service layer
        // to return session errors instead of a 403.
        return $this->auth->canApproveRequest($authUser, $request->submitter)
            && $this->auth->canManageTerminationRequests($authUser, $request->track);
    }

    public function approve(User $authUser, TerminationRequest $request): bool
    {
        return $this->review($authUser, $request);
    }

    public function reject(User $authUser, TerminationRequest $request): bool
    {
        return $this->review($authUser, $request);
    }
}
