<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $user_id
 * @property int $track_id
 * @property string $type
 * @property float $points
 * @property string $reason
 * @property \Carbon\Carbon $effective_date
 * @property int|null $session_id
 * @property int $created_by
 * @property int|null $reversal_of
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property \Carbon\Carbon|null $deleted_at
 */
class MemberAdjustment extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'track_id',
        'type',
        'points',
        'reason',
        'effective_date',
        'session_id',
        'created_by',
        'reversal_of',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'points' => 'decimal:2',
        'effective_date' => 'date',
    ];

    public const TYPE_BONUS = 'bonus';
    public const TYPE_MINUS = 'minus';

    public const TYPES = [
        self::TYPE_BONUS,
        self::TYPE_MINUS,
    ];

    public function scopeBonus($query)
    {
        return $query->where('type', self::TYPE_BONUS);
    }

    public function scopeMinus($query)
    {
        return $query->where('type', self::TYPE_MINUS);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reversal(): BelongsTo
    {
        return $this->belongsTo(MemberAdjustment::class, 'reversal_of');
    }

    public function reversals(): HasMany
    {
        return $this->hasMany(MemberAdjustment::class, 'reversal_of');
    }

    /**
     * Get the signed points value (positive for bonus, negative for minus).
     */
    public function signedPoints(): float
    {
        return $this->type === self::TYPE_MINUS ? -abs($this->points) : abs($this->points);
    }
}
