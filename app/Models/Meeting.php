<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property int|null $track_id
 * @property \Carbon\Carbon $starts_at
 * @property \Carbon\Carbon|null $ends_at
 * @property string|null $location
 * @property string|null $meeting_link
 * @property int $organizer_id
 * @property string|null $agenda
 * @property string $status
 * @property string|null $notes
 * @property string|null $outcome
 * @property string|null $follow_up_actions
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Meeting extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'description',
        'track_id',
        'starts_at',
        'ends_at',
        'location',
        'meeting_link',
        'organizer_id',
        'agenda',
        'status',
        'notes',
        'outcome',
        'follow_up_actions',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_ONGOING = 'ongoing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_SCHEDULED,
        self::STATUS_ONGOING,
        self::STATUS_COMPLETED,
        self::STATUS_CANCELLED,
    ];

    public function scopeUpcoming($query)
    {
        return $query->where('starts_at', '>=', now())
            ->where('status', self::STATUS_SCHEDULED)
            ->orderBy('starts_at');
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function attendees(): HasMany
    {
        return $this->hasMany(MeetingAttendee::class);
    }

    /**
     * Get attendees who have confirmed attendance.
     */
    public function attendeesAttended(): HasMany
    {
        return $this->hasMany(MeetingAttendee::class)->where('status', MeetingAttendee::STATUS_ATTENDED);
    }
}
