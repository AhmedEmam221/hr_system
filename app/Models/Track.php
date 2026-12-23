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
}
