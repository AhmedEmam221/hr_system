<?php

namespace App\Services;

use App\Models\Track;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Service for termination request workflow.
 *
 * Termination is a sensitive operation requiring HR Manager approval.
 * Submitters cannot approve their own requests. Termination is applied
 * only at the approved effective time, not immediately on submission.
 */
class TerminationService
{
    public function __construct(
        private AuditService $audit
    ) {}

    /**
     * Submit a termination request.
     *
     * @throws QueryException if validation fails
     */
    public function submitRequest(
        User $targetUser,
        ?Track $track,
        string $reason,
        ?string $evidenceSummary,
        ?string $requestedEffectiveDate,
        User $submittedBy
    ): \App\Models\TerminationRequest {
        return DB::transaction(function () use ($targetUser, $track, $reason, $evidenceSummary, $requestedEffectiveDate, $submittedBy) {
            $request = \App\Models\TerminationRequest::create([
                'target_user_id' => $targetUser->id,
                'track_id' => $track ? $track->id : null,
                'reason' => $reason,
                'evidence_summary' => $evidenceSummary,
                'requested_effective_date' => $requestedEffectiveDate,
                'submitted_by' => $submittedBy->id,
                'status' => \App\Models\TerminationRequest::STATUS_PENDING,
                'submitted_at' => now(),
            ]);

            $this->audit->log(
                'termination_request.created',
                \App\Models\TerminationRequest::class,
                $request->id,
                $submittedBy,
                null,
                [
                    'target_user_id' => $targetUser->id,
                    'track_id' => $track ? $track->id : null,
                    'reason' => $reason,
                    'status' => $request->status,
                    'requested_effective_date' => $requestedEffectiveDate,
                ],
                $reason,
                $targetUser->id,
                $track ? $track->id : null,
                null,
                'termination_request_' . $request->id
            );

            return $request;
        });
    }

    /**
     * Review a termination request (approve, reject, or request more info).
     *
     * Self-approval is prohibited by default.
     *
     * @param  string  $decision  approved, rejected, or needs_information
     * @throws QueryException if self-approval attempted or invalid state
     */
    public function reviewRequest(
        \App\Models\TerminationRequest $request,
        string $decision,
        User $reviewer,
        ?string $decisionReason = null,
        ?string $effectiveTerminationDate = null
    ): \App\Models\TerminationRequest {
        return DB::transaction(function () use ($request, $decision, $reviewer, $decisionReason, $effectiveTerminationDate) {
            // Self-approval is prohibited by default
            if ($reviewer->id === $request->submitted_by) {
                throw new \Exception('Self-approval of termination requests is prohibited.');
            }

            $before = [
                'status' => $request->status,
                'reviewer_id' => $request->reviewer_id,
                'reviewed_at' => $request->reviewed_at ? $request->reviewed_at->toDateTimeString() : null,
                'decision_reason' => $request->decision_reason,
                'effective_termination_date' => $request->effective_termination_date,
            ];

            $effectiveDate = null;
            if ($decision === \App\Models\TerminationRequest::STATUS_APPROVED) {
                $effectiveDate = $effectiveTerminationDate ?? now()->toDateString();
            }

            $request->update([
                'status' => $decision,
                'reviewer_id' => $reviewer->id,
                'reviewed_at' => now(),
                'decision_reason' => $decisionReason,
                'effective_termination_date' => $effectiveDate,
            ]);

            $after = [
                'status' => $request->status,
                'reviewer_id' => $request->reviewer_id,
                'reviewed_at' => $request->reviewed_at ? $request->reviewed_at->toDateTimeString() : null,
                'decision_reason' => $request->decision_reason,
                'effective_termination_date' => $request->effective_termination_date,
            ];

            $this->audit->log(
                'termination_request.' . $decision,
                \App\Models\TerminationRequest::class,
                $request->id,
                $reviewer,
                $before,
                $after,
                $decisionReason,
                $request->target_user_id,
                $request->track_id,
                $request->id,
                'termination_request_' . $request->id
            );

            return $request->fresh();
        });
    }

    /**
     * Cancel a termination request.
     */
    public function cancelRequest(
        \App\Models\TerminationRequest $request,
        User $cancelledBy,
        ?string $reason = null
    ): \App\Models\TerminationRequest {
        return DB::transaction(function () use ($request, $cancelledBy, $reason) {
            $before = ['status' => $request->status];

            $request->update([
                'status' => \App\Models\TerminationRequest::STATUS_CANCELLED,
                'reviewed_at' => now(),
                'decision_reason' => $reason ?? 'Cancelled by ' . $cancelledBy->name,
            ]);

            $after = ['status' => $request->status];

            $this->audit->log(
                'termination_request.cancelled',
                \App\Models\TerminationRequest::class,
                $request->id,
                $cancelledBy,
                $before,
                $after,
                $reason,
                $request->target_user_id,
                $request->track_id,
                null,
                'termination_request_' . $request->id
            );

            return $request->fresh();
        });
    }
}
