<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $target_user_id
 * @property int|null $track_id
 * @property string $reason
 * @property string|null $evidence_summary
 * @property \Carbon\Carbon|null $requested_effective_date
 * @property int $submitted_by
 * @property string $status
 * @property int|null $reviewer_id
 * @property \Carbon\Carbon $submitted_at
 * @property \Carbon\Carbon|null $reviewed_at
 * @property string|null $decision_reason
 * @property \Carbon\Carbon|null $effective_termination_date
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class TerminationRequest extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'target_user_id',
        'track_id',
        'reason',
        'evidence_summary',
        'requested_effective_date',
        'submitted_by',
        'status',
        'reviewer_id',
        'submitted_at',
        'reviewed_at',
        'decision_reason',
        'effective_termination_date',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'requested_effective_date' => 'date',
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'effective_termination_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_NEEDS_INFORMATION = 'needs_information';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_UNDER_REVIEW,
        self::STATUS_NEEDS_INFORMATION,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
    ];

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(EvidenceAttachment::class, 'attachable_id')
            ->where('attachable_type', self::class);
    }
}
