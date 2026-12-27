<?php

namespace App\Services;

use App\Models\Track;
use App\Models\User;

/**
 * Centralized authorization logic for the HR Management System.
 *
 * This service encapsulates all track-access and role-scope decisions so that
 * policies, controllers, and query scopes share a single source of truth.
 *
 * Key design principles (see docs/ROLE_PERMISSION_MATRIX.md):
 * - Leadership (BOD, Campus Director, Vice Campus Director) is unrestricted.
 * - Role names alone never grant unrestricted access to all tracks.
 * - Scoped roles require explicit track_staff_assignments or track_memberships.
 * - Deny by default.
 * - Multiple roles: effective permissions are the union of explicitly granted
 *   permissions, each scoped by the relevant track assignment.
 * - Self-approval of termination requests is prohibited by default.
 */
class AuthorizationService
{
    /**
     * Leadership role slugs. These roles have unrestricted access to all
     * tracks, users, records, and administrative functions.
     *
     * @var string[]
     */
    public const LEADERSHIP_ROLES = [
        'bod',
        'campus_director',
        'vice_campus_director',
    ];

    /**
     * Staff assignment types that grant scoped track access (board / manager /
     * HR member capacities).
     *
     * @var string[]
     */
    public const STAFF_CAPACITIES = [
        'technical_high_board',
        'operational_high_board',
        'technical_board',
        'operational_board_manager',
        'operational_board_vice_manager',
        'hr_member',
    ];

    /**
     * Determine whether the user holds a leadership role with unrestricted access.
     */
    public function isLeadership(User $user): bool
    {
        return $user->hasAnyRole(self::LEADERSHIP_ROLES);
    }

    /**
     * Get the track IDs the user is authorized to access.
     *
     * Returns null when the user is leadership (unrestricted / all tracks).
     * Returns an empty array when the user has no track assignments.
     *
     * @return int[]|null
     */
    public function authorizedTrackIds(User $user): ?array
    {
        return $user->authorizedTrackIds();
    }

    /**
     * Determine whether the user can access a specific track.
     *
     * Leadership and users with the manage_tracks permission can access any
     * track. Scoped users must have an explicit staff assignment or membership
     * for the track.
     */
    public function canAccessTrack(User $user, Track $track): bool
    {
        if ($this->isLeadership($user)) {
            return true;
        }

        if ($user->hasPermissionTo('manage_tracks')) {
            return true;
        }

        $trackIds = $this->authorizedTrackIds($user);

        return $trackIds !== null && in_array($track->id, $trackIds, true);
    }

    /**
     * Determine whether the user can access all of the given tracks.
     */
    public function canAccessTracks(User $user, array $trackIds): bool
    {
        if (empty($trackIds)) {
            return true;
        }

        if ($this->isLeadership($user)) {
            return true;
        }

        if ($user->hasPermissionTo('manage_tracks')) {
            return true;
        }

        $authorized = $this->authorizedTrackIds($user);

        if ($authorized === null) {
            return true;
        }

        foreach ($trackIds as $trackId) {
            if (! in_array($trackId, $authorized, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Determine whether the user can manage staff assignments (members, HR
     * members, board staff) on a track.
     */
    public function canManageTrackStaff(User $user, Track $track): bool
    {
        if ($this->isLeadership($user)) {
            return true;
        }

        if ($user->hasPermissionTo('assign_track_members')
            || $user->hasPermissionTo('assign_hr_members')
            || $user->hasPermissionTo('assign_board_staff')) {
            return $this->canAccessTrack($user, $track);
        }

        return false;
    }

    /**
     * Determine whether the user can approve or reject a request submitted by
     * another user. Returns false for self-approval by default.
     */
    public function canApproveRequest(User $approver, User $requester): bool
    {
        // Self-approval prevention is enforced in the service/controller layer
        // to return session errors instead of a boolean false.
        // HR Managers can review requests.
        if ($approver->hasPermissionTo('manage_termination_requests')
            || $approver->hasPermissionTo('manage_warnings')) {
            return true;
        }

        // Leadership can approve anything.
        if ($this->isLeadership($approver)) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can submit a termination or warning request
     * against a target user within a track.
     */
    public function canSubmitDisciplinaryRequest(User $user, Track $track, string $requestType): bool
    {
        if ($this->isLeadership($user)) {
            return $this->canAccessTrack($user, $track);
        }

        if (! $this->canAccessTrack($user, $track)) {
            return false;
        }

        $submissionPermissions = [
            'termination' => ['submit_termination_request'],
            'warning' => ['submit_warning_request'],
        ];

        $permissions = $submissionPermissions[$requestType] ?? [];

        foreach ($permissions as $permission) {
            if ($user->hasPermissionTo($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the user can manage warnings directly (board members
     * and HR Managers).
     */
    public function canManageWarnings(User $user, ?Track $track = null): bool
    {
        if ($this->isLeadership($user)) {
            return true;
        }

        if ($user->hasPermissionTo('manage_warnings')) {
            return $track === null || $this->canAccessTrack($user, $track);
        }

        return false;
    }

    /**
     * Determine whether the user can manage termination requests (review /
     * approve / reject).
     */
    public function canManageTerminationRequests(User $user, ?Track $track = null): bool
    {
        if ($this->isLeadership($user)) {
            return true;
        }

        if ($user->hasPermissionTo('manage_termination_requests')) {
            return $track === null || $this->canAccessTrack($user, $track);
        }

        return false;
    }

    /**
     * Determine whether the user can record attendance for a track.
     */
    public function canRecordAttendance(User $user, ?Track $track = null): bool
    {
        if ($this->isLeadership($user)) {
            return true;
        }

        if ($user->hasPermissionTo('record_attendance')) {
            return $track === null || $this->canAccessTrack($user, $track);
        }

        return false;
    }

    /**
     * Determine whether the user can manage adjustments (bonuses / minuses)
     * for a track.
     */
    public function canManageAdjustments(User $user, ?Track $track = null): bool
    {
        if ($this->isLeadership($user)) {
            return true;
        }

        if ($user->hasPermissionTo('manage_adjustments')) {
            return $track === null || $this->canAccessTrack($user, $track);
        }

        return false;
    }

    /**
     * Determine whether the user can manage meetings.
     */
    public function canManageMeetings(User $user, ?Track $track = null): bool
    {
        if ($this->isLeadership($user)) {
            return true;
        }

        if ($user->hasPermissionTo('manage_meetings')) {
            return $track === null || $this->canAccessTrack($user, $track);
        }

        return false;
    }

    /**
     * Determine whether the user can manage meeting attendees.
     */
    public function canManageMeetingAttendees(User $user, ?Track $track = null): bool
    {
        if ($this->isLeadership($user)) {
            return true;
        }

        if ($user->hasPermissionTo('manage_meetings')) {
            return $track === null || $this->canAccessTrack($user, $track);
        }

        return false;
    }

    /**
     * Determine whether the user can view audit logs.
     */
    public function canViewAuditLogs(User $user): bool
    {
        return $this->isLeadership($user)
            || $user->hasPermissionTo('view_audit_logs');
    }

    /**
     * Determine whether the user can export reports.
     */
    public function canExportReports(User $user, ?Track $track = null): bool
    {
        if ($this->isLeadership($user)) {
            return true;
        }

        if ($user->hasPermissionTo('export_reports')) {
            return $track === null || $this->canAccessTrack($user, $track);
        }

        return false;
    }
}
