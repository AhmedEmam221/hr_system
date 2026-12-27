<?php

namespace App\Policies;

use App\Models\MeetingAttendee;
use App\Models\User;
use App\Services\AuthorizationService;

/**
 * Policy for meeting attendees.
 *
 * Meeting organizers and users with manage_meetings permission can manage
 * attendees within their track scope.
 */
class MeetingAttendeePolicy
{
    public function __construct(
        private AuthorizationService $auth
    ) {}

    public function viewAny(User $user): bool
    {
        return $this->auth->isLeadership($user)
            || $user->hasPermissionTo('manage_meetings');
    }

    public function view(User $authUser, MeetingAttendee $attendee): bool
    {
        return $this->auth->canManageMeetingAttendees(
            $authUser,
            $attendee->meeting->track
        );
    }

    public function create(User $authUser, MeetingAttendee $attendee): bool
    {
        return $this->auth->canManageMeetingAttendees(
            $authUser,
            $attendee->meeting->track
        );
    }

    public function update(User $authUser, MeetingAttendee $attendee): bool
    {
        // Attendees can update their own response (attended/absent/excused)
        if ($authUser->is($attendee->user)) {
            return true;
        }

        return $this->auth->canManageMeetingAttendees(
            $authUser,
            $attendee->meeting->track
        );
    }

    public function delete(User $authUser, MeetingAttendee $attendee): bool
    {
        return $this->auth->isLeadership($authUser)
            || $this->auth->canManageMeetingAttendees(
                $authUser,
                $attendee->meeting->track
            );
    }
}
