<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string $category
 * @property bool $is_active
 */
class Track extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'slug',
        'description',
        'category',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TrackMembership::class);
    }

    public function staffAssignments(): HasMany
    {
        return $this->hasMany(TrackStaffAssignment::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'track_memberships');
    }

    /**
     * Users assigned as staff for this track in the given capacities.
     *
     * @param  string[]  $capacities
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    public function staff(array $capacities): \Illuminate\Database\Eloquent\Collection
    {
        return $this->staffAssignments()
            ->whereIn('assignment_type', $capacities)
            ->get()
            ->map->user
            ->unique('id')
            ->values();
    }

    /**
     * Scope tracks accessible by the given user.
     *
     * Leadership and manage_tracks users see all tracks. Scoped users only
     * see tracks they are assigned to via staff assignment or membership.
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

        if ($actingUser->hasPermissionTo('manage_tracks')) {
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

        return $query->whereIn('id', $trackIds);
    }
}
