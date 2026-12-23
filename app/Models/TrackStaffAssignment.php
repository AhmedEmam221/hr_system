<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A user's staff responsibility for a track in a given capacity
 * (e.g. technical_high_board, operational_high_board, technical_board,
 * operational_board_manager, operational_board_vice_manager, hr_member).
 *
 * @property int $id
 * @property int $user_id
 * @property int $track_id
 * @property string $assignment_type
 */
class TrackStaffAssignment extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'track_id',
        'assignment_type',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function track()
    {
        return $this->belongsTo(Track::class);
    }
}
