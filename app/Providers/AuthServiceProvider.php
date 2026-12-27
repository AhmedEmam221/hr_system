<?php

namespace App\Providers;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\MemberAdjustment;
use App\Models\Meeting;
use App\Models\MeetingAttendee;
use App\Models\Session;
use App\Models\TerminationRequest;
use App\Models\Track;
use App\Models\TrackMembership;
use App\Models\TrackStaffAssignment;
use App\Models\User;
use App\Models\Warning;
use App\Models\WarningRequest;
use App\Policies\AttendancePolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\MemberAdjustmentPolicy;
use App\Policies\MeetingAttendeePolicy;
use App\Policies\MeetingPolicy;
use App\Policies\SessionPolicy;
use App\Policies\TerminationRequestPolicy;
use App\Policies\TrackMembershipPolicy;
use App\Policies\TrackPolicy;
use App\Policies\TrackStaffAssignmentPolicy;
use App\Policies\UserPolicy;
use App\Policies\WarningPolicy;
use App\Policies\WarningRequestPolicy;
use App\Services\AuthorizationService;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        User::class => UserPolicy::class,
        Track::class => TrackPolicy::class,
        TrackMembership::class => TrackMembershipPolicy::class,
        TrackStaffAssignment::class => TrackStaffAssignmentPolicy::class,
        Session::class => SessionPolicy::class,
        Attendance::class => AttendancePolicy::class,
        MemberAdjustment::class => MemberAdjustmentPolicy::class,
        WarningRequest::class => WarningRequestPolicy::class,
        Warning::class => WarningPolicy::class,
        TerminationRequest::class => TerminationRequestPolicy::class,
        AuditLog::class => AuditLogPolicy::class,
        Meeting::class => MeetingPolicy::class,
        MeetingAttendee::class => MeetingAttendeePolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        // Bind the centralized authorization service as a singleton so that
        // policies, controllers, and query scopes share one source of truth.
        $this->app->singleton(AuthorizationService::class, function ($app) {
            return new AuthorizationService();
        });

        // Gate for checking whether a user can access a specific track.
        Gate::define('access-track', function (User $user, Track $track) {
            return app(AuthorizationService::class)->canAccessTrack($user, $track);
        });

        // Gate for checking whether a user can manage staff on a track.
        Gate::define('manage-track-staff', function (User $user, Track $track) {
            return app(AuthorizationService::class)->canManageTrackStaff($user, $track);
        });

        // Gate for checking whether a user can record attendance for a session.
        Gate::define('record-session-attendance', function (User $user, Session $session) {
            return app(AuthorizationService::class)->canRecordAttendance($user, $session->track);
        });

        // Gate for checking whether a user can manage a meeting.
        Gate::define('manage-meeting', function (User $user, Meeting $meeting) {
            return app(AuthorizationService::class)->canManageMeetings($user, $meeting->track);
        });
    }
}
