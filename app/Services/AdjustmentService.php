<?php

namespace App\Services;

use App\Models\MemberAdjustment;
use App\Models\Session;
use App\Models\Track;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Service for bonus and minus adjustments.
 *
 * Totals are calculated from adjustment transactions rather than stored
 * as independently editable totals. All changes are audited.
 */
class AdjustmentService
{
    public function __construct(
        private AuditService $audit
    ) {}

    /**
     * Create a bonus or minus adjustment.
     *
     * @throws QueryException if validation fails
     */
    public function createAdjustment(
        User $member,
        Track $track,
        string $type,
        float $points,
        string $reason,
        ?Session $session = null,
        ?User $createdBy = null
    ): MemberAdjustment {
        return DB::transaction(function () use ($member, $track, $type, $points, $reason, $session, $createdBy) {
            $adjustment = MemberAdjustment::create([
                'user_id' => $member->id,
                'track_id' => $track->id,
                'type' => $type,
                'points' => abs($points),
                'reason' => $reason,
                'effective_date' => now()->toDateString(),
                'session_id' => $session ? $session->id : null,
                'created_by' => $createdBy ? $createdBy->id : auth()->id(),
            ]);

            $this->audit->log(
                'adjustment.created',
                MemberAdjustment::class,
                $adjustment->id,
                $createdBy ?? auth()->user(),
                null,
                [
                    'type' => $adjustment->type,
                    'points' => $adjustment->points,
                    'reason' => $adjustment->reason,
                    'effective_date' => $adjustment->effective_date,
                ],
                $reason,
                $member->id,
                $track->id
            );

            return $adjustment;
        });
    }

    /**
     * Update an existing adjustment.
     *
     * Creates an audit record with before/after values.
     */
    public function updateAdjustment(
        MemberAdjustment $adjustment,
        array $data,
        ?User $changedBy = null
    ): MemberAdjustment {
        return DB::transaction(function () use ($adjustment, $data, $changedBy) {
            $before = [
                'type' => $adjustment->type,
                'points' => $adjustment->points,
                'reason' => $adjustment->reason,
                'effective_date' => $adjustment->effective_date,
            ];

            $allowed = ['type', 'points', 'reason', 'effective_date'];
            $updateData = array_filter($data, fn ($key) => in_array($key, $allowed, true), ARRAY_FILTER_USE_KEY);
            $adjustment->update($updateData);

            $after = [
                'type' => $adjustment->type,
                'points' => $adjustment->points,
                'reason' => $adjustment->reason,
                'effective_date' => $adjustment->effective_date,
            ];

            $this->audit->log(
                'adjustment.updated',
                MemberAdjustment::class,
                $adjustment->id,
                $changedBy ?? auth()->user(),
                $before,
                $after,
                $data['reason'] ?? null,
                $adjustment->user_id,
                $adjustment->track_id
            );

            return $adjustment->fresh();
        });
    }

    /**
     * Reverse an adjustment by creating a reversing entry.
     *
     * The original adjustment is not deleted; a new adjustment with
     * opposite sign and same magnitude is created, linked via reversal_of.
     */
    public function reverseAdjustment(
        MemberAdjustment $adjustment,
        string $reason,
        ?User $reversedBy = null
    ): MemberAdjustment {
        return DB::transaction(function () use ($adjustment, $reason, $reversedBy) {
            $reversal = MemberAdjustment::create([
                'user_id' => $adjustment->user_id,
                'track_id' => $adjustment->track_id,
                'type' => $adjustment->type === MemberAdjustment::TYPE_BONUS
                    ? MemberAdjustment::TYPE_MINUS
                    : MemberAdjustment::TYPE_BONUS,
                'points' => $adjustment->points,
                'reason' => $reason,
                'effective_date' => now()->toDateString(),
                'session_id' => $adjustment->session_id,
                'created_by' => $reversedBy ? $reversedBy->id : auth()->id(),
                'reversal_of' => $adjustment->id,
            ]);

            $this->audit->log(
                'adjustment.reversed',
                MemberAdjustment::class,
                $reversal->id,
                $reversedBy ?? auth()->user(),
                null,
                [
                    'original_adjustment_id' => $adjustment->id,
                    'type' => $reversal->type,
                    'points' => $reversal->points,
                    'reason' => $reversal->reason,
                ],
                $reason,
                $adjustment->user_id,
                $adjustment->track_id
            );

            return $reversal;
        });
    }

    /**
     * Calculate the net adjustment total for a user within a track.
     *
     * Sums all non-deleted adjustments (bonuses positive, minuses negative).
     */
    public function calculateTotal(User $member, ?Track $track = null): float
    {
        $query = MemberAdjustment::where('user_id', $member->id)
            ->whereNull('deleted_at');

        if ($track) {
            $query->where('track_id', $track->id);
        }

        $adjustments = $query->get();

        return $adjustments->sum(fn ($a) => $a->signedPoints());
    }

    /**
     * Get adjustment history for a user.
     */
    public function getHistory(User $member, ?Track $track = null)
    {
        $query = MemberAdjustment::where('user_id', $member->id)
            ->with(['track', 'creator', 'reversal'])
            ->orderBy('effective_date', 'desc')
            ->orderBy('created_at', 'desc');

        if ($track) {
            $query->where('track_id', $track->id);
        }

        return $query->get();
    }
}
