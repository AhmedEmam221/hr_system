<?php

namespace App\Providers;

use App\Models\Attendance;
use App\Models\Session;
use App\Models\Track;
use App\Models\TrackMembership;
use App\Models\TrackStaffAssignment;
use App\Models\User;
use App\Policies\AttendancePolicy;
use App\Policies\SessionPolicy;
use App\Policies\TrackMembershipPolicy;
use App\Policies\TrackPolicy;
use App\Policies\TrackStaffAssignmentPolicy;
use App\Policies\UserPolicy;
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
    }
}
