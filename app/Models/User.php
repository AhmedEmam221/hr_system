<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Get whether the account is active (not deactivated).
     */
    public function isActive(): bool
    {
        return $this->is_active === true;
    }

    /**
     * Track memberships: tracks this user belongs to as a member.
     */
    public function trackMemberships()
    {
        return $this->hasMany(TrackMembership::class);
    }

    public function tracks()
    {
        return $this->belongsToMany(Track::class, 'track_memberships');
    }

    /**
     * Staff assignments: tracks this user is responsible for, by capacity.
     */
    public function trackStaffAssignments()
    {
        return $this->hasMany(TrackStaffAssignment::class);
    }

    /**
     * Track IDs for which this user has a staff responsibility in the given capacities.
     *
     * @param  string[]  $capacities
     * @return int[]
     */
    public function staffTrackIds(array $capacities): array
    {
        return $this->trackStaffAssignments
            ->whereIn('assignment_type', $capacities)
            ->pluck('track_id')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Check whether this user is assigned staff responsibility for a track in a given capacity.
     */
    public function isStaffForTrack(Track $track, string $assignmentType): bool
    {
        return $this->trackStaffAssignments()
            ->where('track_id', $track->id)
            ->where('assignment_type', $assignmentType)
            ->exists();
    }

    /**
     * All track IDs this user can see/act upon, combining staff assignments
     * and memberships. Leadership roles are unbounded and return null.
     *
     * @return int[]|null null means unrestricted (all tracks)
     */
    public function authorizedTrackIds(): ?array
    {
        // Leadership roles have unrestricted access; handled by policies via roles.
        if ($this->hasAnyRole([
            'bod',
            'campus_director',
            'vice_campus_director',
        ])) {
            return null;
        }

        return $this->trackStaffAssignments
            ->pluck('track_id')
            ->merge($this->tracks->pluck('id'))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * The roles this user holds, keyed by role name.
     */
    public function roleNames(): array
    {
        return $this->getRoleNames()->all();
    }

    /**
     * Scope users accessible by the given user.
     *
     * Leadership sees all users. Users with manage_users see all users.
     * Scoped users only see users who share at least one authorized track.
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

        if ($actingUser->hasPermissionTo('manage_users')) {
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

        return $query->whereHas('trackMemberships', function ($q) use ($trackIds) {
            $q->whereIn('track_id', $trackIds);
        });
    }
}
