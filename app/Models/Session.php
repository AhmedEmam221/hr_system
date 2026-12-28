<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $track_id
 * @property string $title
 * @property string|null $description
 * @property \Carbon\Carbon $starts_at
 * @property \Carbon\Carbon|null $ends_at
 * @property string|null $location
 * @property string|null $meeting_link
 * @property int $created_by
 * @property int|null $attendance_monitor_id
 * @property string $status
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 */
class Session extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'track_id',
        'title',
        'description',
        'starts_at',
        'ends_at',
        'location',
        'meeting_link',
        'created_by',
        'attendance_monitor_id',
        'status',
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
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_SCHEDULED,
        self::STATUS_IN_PROGRESS,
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

    /**
     * Scope sessions accessible by the given user.
     *
     * Leadership sees all sessions. Non-leadership users only see sessions
     * for tracks they are assigned to (via staff assignment or membership),
     * regardless of view_sessions/manage_sessions permissions.
     *
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeAccessibleBy($query, User $actingUser)
    {
        if ($actingUser->hasAnyRole([
            'bod',
            'campus_director',
            'vice_campus_director',
        ])) {
            return $query;
        }

        $trackIds = $actingUser->trackStaffAssignments
            ->pluck('track_id')
            ->merge($actingUser->tracks->pluck('id'))
            ->unique()
            ->values()
            ->all();

        if (empty($trackIds)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('track_id', $trackIds);
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(Track::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendanceMonitor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attendance_monitor_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Get attendance count by status.
     *
     * @return array<string, int>
     */
    public function attendanceSummary(): array
    {
        $summary = [];
        foreach (Attendance::STATUSES as $status) {
            $summary[$status] = $this->attendances()->where('status', $status)->count();
        }

        return $summary;
    }

    /**
     * Get attendance count by status across all sessions (static query).
     *
     * @return array<string, int>
     */
    public static function attendanceSummaryStats(): array
    {
        $summary = [];
        foreach (self::STATUSES as $status) {
            $summary[$status] = self::join('attendances', 'sessions.id', '=', 'attendances.session_id')
                ->where('attendances.status', $status)
                ->count();
        }

        return $summary;
    }
}
