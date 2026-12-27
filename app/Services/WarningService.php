<?php

namespace App\Services;

use App\Models\Track;
use App\Models\User;
use App\Models\Warning;
use App\Models\WarningRequest;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Service for warning management workflow.
 *
 * HR Members submit warning requests. Board members and HR Managers can
 * review, approve, or reject requests. Approved requests become official
 * warning records. All transitions are enforced server-side within
 * database transactions.
 */
class WarningService
{
    public function __construct(
        private AuditService $audit
    ) {}

    /**
     * Submit a warning request.
     *
     * HR Members submit requests; board members can create requests directly
     * within their track scope.
     *
     * @throws QueryException if validation fails
     */
    public function submitRequest(
        User $targetUser,
        Track $track,
        string $reason,
        User $submittedBy
    ): WarningRequest {
        return DB::transaction(function () use ($targetUser, $track, $reason, $submittedBy) {
            $request = WarningRequest::create([
                'target_user_id' => $targetUser->id,
                'track_id' => $track->id,
                'reason' => $reason,
                'submitted_by' => $submittedBy->id,
                'status' => WarningRequest::STATUS_PENDING,
                'submitted_at' => now(),
            ]);

            $this->audit->log(
                'warning_request.created',
                WarningRequest::class,
                $request->id,
                $submittedBy,
                null,
                [
                    'target_user_id' => $targetUser->id,
                    'track_id' => $track->id,
                    'reason' => $reason,
                    'status' => $request->status,
                ],
                $reason,
                $targetUser->id,
                $track->id
            );

            return $request;
        });
    }

    /**
     * Review a warning request (approve, reject, or request more info).
     *
     * @param  string  $decision  approved, rejected, or needs_information
     * @throws QueryException if the request is not in a reviewable state
     */
    public function reviewRequest(
        WarningRequest $request,
        string $decision,
        User $reviewer,
        ?string $decisionReason = null
    ): WarningRequest {
        return DB::transaction(function () use ($request, $decision, $reviewer, $decisionReason) {
            // Self-approval is prohibited by default
            if ($reviewer->id === $request->submitted_by) {
                throw new \Exception('Self-approval of warning requests is prohibited.');
            }

            $before = [
                'status' => $request->status,
                'reviewer_id' => $request->reviewer_id,
                'reviewed_at' => $request->reviewed_at ? $request->reviewed_at->toDateTimeString() : null,
                'decision_reason' => $request->decision_reason,
            ];

            $request->update([
                'status' => $decision,
                'reviewer_id' => $reviewer->id,
                'reviewed_at' => now(),
                'decision_reason' => $decisionReason,
            ]);

            $after = [
                'status' => $request->status,
                'reviewer_id' => $request->reviewer_id,
                'reviewed_at' => $request->reviewed_at ? $request->reviewed_at->toDateTimeString() : null,
                'decision_reason' => $request->decision_reason,
            ];

            $this->audit->log(
                'warning_request.' . $decision,
                WarningRequest::class,
                $request->id,
                $reviewer,
                $before,
                $after,
                $decisionReason,
                $request->target_user_id,
                $request->track_id,
                $request->id,
                'warning_request_' . $request->id
            );

            // If approved, create the official warning record
            if ($decision === WarningRequest::STATUS_APPROVED) {
                $warningTrackId = $request->track_id;
                $warning = Warning::create([
                    'target_user_id' => $request->target_user_id,
                    'track_id' => $warningTrackId,
                    'reason' => $request->reason,
                    'issued_by' => $reviewer->id,
                    'source_request_id' => $request->id,
                    'issued_at' => now(),
                ]);

                $request->update(['warning_id' => $warning->id]);

                $this->audit->log(
                    'warning.created',
                    Warning::class,
                    $warning->id,
                    $reviewer,
                    null,
                    [
                        'target_user_id' => $warning->target_user_id,
                        'track_id' => $warning->track_id,
                        'reason' => $warning->reason,
                        'issued_by' => $warning->issued_by,
                        'source_request_id' => $warning->source_request_id,
                    ],
                    'Warning approved from request #' . $request->id,
                    $warning->target_user_id,
                    $warningTrackId,
                    $request->id,
                    'warning_request_' . $request->id
                );
            }

            return $request->fresh();
        });
    }

    /**
     * Cancel a warning request.
     */
    public function cancelRequest(
        WarningRequest $request,
        User $cancelledBy,
        ?string $reason = null
    ): WarningRequest {
        return DB::transaction(function () use ($request, $cancelledBy, $reason) {
            $before = ['status' => $request->status];

            $request->update([
                'status' => WarningRequest::STATUS_CANCELLED,
                'reviewed_at' => now(),
                'decision_reason' => $reason ?? 'Cancelled by ' . $cancelledBy->name,
            ]);

            $after = ['status' => $request->status];

            $this->audit->log(
                'warning_request.cancelled',
                WarningRequest::class,
                $request->id,
                $cancelledBy,
                $before,
                $after,
                $reason,
                $request->target_user_id,
                $request->track_id
            );

            return $request->fresh();
        });
    }
}
