<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;
use App\Services\AuthorizationService;

/**
 * Policy for attendance records.
 *
 * Leadership and record_attendance users can manage all attendance.
 * Scoped users can only manage attendance for tracks they are assigned to.
 */
class AttendancePolicy
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('record_attendance');
    }

    public function view(User $authUser, Attendance $attendance): bool
    {
        return $this->auth->canAccessTrack(
            $authUser,
            $attendance->session->track
        );
    }

    public function create(User $authUser, Attendance $attendance): bool
    {
        return $this->auth->canRecordAttendance(
            $authUser,
            $attendance->session->track
        );
    }

    public function update(User $authUser, Attendance $attendance): bool
    {
        return $this->auth->canRecordAttendance(
            $authUser,
            $attendance->session->track
        );
    }

    public function delete(User $authUser, Attendance $attendance): bool
    {
        return $this->auth->isLeadership($authUser)
            || ($authUser->hasPermissionTo('record_attendance')
                && $this->auth->canAccessTrack(
                    $authUser,
                    $attendance->session->track
                ));
    }
}
