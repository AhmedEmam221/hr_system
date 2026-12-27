<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $target_user_id
 * @property int $track_id
 * @property string $reason
 * @property int $issued_by
 * @property int|null $source_request_id
 * @property \Carbon\Carbon $issued_at
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Warning extends Model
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
        'issued_by',
        'source_request_id',
        'issued_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'issued_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function sourceRequest(): BelongsTo
    {
        return $this->belongsTo(WarningRequest::class, 'source_request_id');
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(EvidenceAttachment::class, 'attachable_id')
            ->where('attachable_type', self::class);
    }
}
