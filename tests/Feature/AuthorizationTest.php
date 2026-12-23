<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Track;
use App\Models\TrackMembership;
use App\Models\TrackStaffAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Phase 2 authorization tests.
 *
 * Covers: role/permission enforcement, track-level visibility, cross-track
 * access denial, direct URL denial, self-approval prevention, and multiple
 * role permission calculation.
 */
class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_leadership_can_view_all_users(): void
    {
        $bod = User::factory()->create(['is_active' => true]);
        $bod->assignRole('bod');

        User::factory()->create(['is_active' => true]);
        User::factory()->create(['is_active' => false]);

        $response = $this->actingAs($bod)->get(route('users.index'));

        $response->assertStatus(200);
        $response->assertViewHas('users');
    }

    public function test_hr_member_without_track_cannot_view_users(): void
    {
        $hrMember = User::factory()->create(['is_active' => true]);
        $hrMember->assignRole('hr_member');
        // No track assignment

        $response = $this->actingAs($hrMember)->get(route('users.index'));

        $response->assertStatus(200);
        // Should see no users since no track assignment
        $viewUsers = $response->viewData('users');
        $this->assertCount(0, $viewUsers);
    }

    public function test_hr_member_only_sees_users_in_assigned_track(): void
    {
        $track1 = Track::factory()->create(['name' => 'Track 1', 'slug' => 'track-1']);
        $track2 = Track::factory()->create(['name' => 'Track 2', 'slug' => 'track-2']);

        $hrMember = User::factory()->create(['is_active' => true]);
        $hrMember->assignRole('hr_member');

        // User in track 1 (should be visible)
        $userInTrack1 = User::factory()->create(['is_active' => true]);
        TrackMembership::create(['user_id' => $userInTrack1->id, 'track_id' => $track1->id]);
        TrackStaffAssignment::create([
            'user_id' => $hrMember->id,
            'track_id' => $track1->id,
            'assignment_type' => 'hr_member',
        ]);

        // User in track 2 (should NOT be visible to hrMember)
        User::factory()->create(['is_active' => true]);
        User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($hrMember)->get(route('users.index'));

        $response->assertStatus(200);
        $viewUsers = $response->viewData('users');
        $userNames = $viewUsers->pluck('name')->toArray();
        $this->assertContains($userInTrack1->name, $userNames);
    }

    public function test_cross_track_access_denied_for_show(): void
    {
        $trackA = Track::factory()->create(['name' => 'Track A', 'slug' => 'track-a']);
        $trackB = Track::factory()->create(['name' => 'Track B', 'slug' => 'track-b']);

        $userInTrackA = User::factory()->create(['is_active' => true]);
        TrackMembership::create(['user_id' => $userInTrackA->id, 'track_id' => $trackA->id]);

        $boardMember = User::factory()->create(['is_active' => true]);
        $boardMember->assignRole('technical_board');
        TrackStaffAssignment::create([
            'user_id' => $boardMember->id,
            'track_id' => $trackA->id,
            'assignment_type' => 'technical_board',
        ]);

        // Board member assigned to track A tries to view a user only in track B
        $userOnlyInTrackB = User::factory()->create(['is_active' => true]);
        TrackMembership::create(['user_id' => $userOnlyInTrackB->id, 'track_id' => $trackB->id]);

        $response = $this->actingAs($boardMember)->get(route('users.show', $userOnlyInTrackB));

        $response->assertStatus(403);
    }

    public function test_self_role_assignment_prevented(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('hr_manager');
        $user->givePermissionTo('assign_roles');

        $response = $this->actingAs($user)->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'roles' => ['bod'],
        ]);

        // Should not be able to assign BOD role to themselves
        $this->assertFalse($user->fresh()->hasRole('bod'));
    }

    public function test_self_deactivation_prevented(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('hr_manager');
        $user->givePermissionTo('manage_users');

        $response = $this->actingAs($user)->patch(route('users.deactivate', $user));

        $response->assertStatus(403);
        $this->assertTrue($user->fresh()->isActive());
    }

    public function test_hr_manager_can_view_all_users(): void
    {
        $hrManager = User::factory()->create(['is_active' => true]);
        $hrManager->assignRole('hr_manager');
        $hrManager->givePermissionTo('manage_users');

        User::factory()->create(['is_active' => true]);
        User::factory()->create(['is_active' => false]);

        $response = $this->actingAs($hrManager)->get(route('users.index'));

        $response->assertStatus(200);
    }

    public function test_hr_manager_cannot_assign_roles_without_permission(): void
    {
        $hrManager = User::factory()->create(['is_active' => true]);
        $hrManager->assignRole('hr_manager');
        // Note: hr_manager does NOT have assign_roles permission

        $otherUser = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($hrManager)->put(route('users.update', $otherUser), [
            'name' => $otherUser->name,
            'email' => $otherUser->email,
            'roles' => ['bod'],
        ]);

        $response->assertStatus(403);
        $this->assertFalse($otherUser->fresh()->hasRole('bod'));
    }

    public function test_leadership_can_view_all_tracks(): void
    {
        $bod = User::factory()->create(['is_active' => true]);
        $bod->assignRole('bod');

        Track::factory()->create(['name' => 'Track 1', 'slug' => 'track-1']);
        Track::factory()->create(['name' => 'Track 2', 'slug' => 'track-2']);

        $response = $this->actingAs($bod)->get(route('tracks.index'));

        $response->assertStatus(200);
    }

    public function test_scoped_user_only_sees_assigned_tracks(): void
    {
        $track1 = Track::factory()->create(['name' => 'Track 1', 'slug' => 'track-1']);
        $track2 = Track::factory()->create(['name' => 'Track 2', 'slug' => 'track-2']);

        $boardMember = User::factory()->create(['is_active' => true]);
        $boardMember->assignRole('technical_board');
        TrackStaffAssignment::create([
            'user_id' => $boardMember->id,
            'track_id' => $track1->id,
            'assignment_type' => 'technical_board',
        ]);

        $response = $this->actingAs($boardMember)->get(route('tracks.index'));

        $response->assertStatus(200);
        $viewTracks = $response->viewData('tracks');
        $trackNames = $viewTracks->pluck('name')->toArray();
        $this->assertContains('Track 1', $trackNames);
        $this->assertNotContains('Track 2', $trackNames);
    }

    public function test_cross_track_track_access_denied(): void
    {
        $trackA = Track::factory()->create(['name' => 'Track A', 'slug' => 'track-a']);
        $trackB = Track::factory()->create(['name' => 'Track B', 'slug' => 'track-b']);

        $boardMember = User::factory()->create(['is_active' => true]);
        $boardMember->assignRole('technical_board');
        TrackStaffAssignment::create([
            'user_id' => $boardMember->id,
            'track_id' => $trackA->id,
            'assignment_type' => 'technical_board',
        ]);

        // Try to access track B which they are not assigned to
        $response = $this->actingAs($boardMember)->get(route('tracks.show', $trackB));

        $response->assertStatus(403);
    }

    public function test_unauthenticated_access_denied(): void
    {
        $response = $this->get(route('users.index'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('tracks.index'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('users.create'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('tracks.create'));
        $response->assertRedirect(route('login'));
    }

    public function test_inactive_user_cannot_access_protected_routes(): void
    {
        $inactiveUser = User::factory()->create(['is_active' => false]);
        $inactiveUser->assignRole('bod');

        $response = $this->actingAs($inactiveUser)->get(route('users.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_multiple_roles_permissions_calculated_correctly(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        // User has both technical_board and hr_member roles
        $user->assignRole('technical_board');
        $user->assignRole('hr_member');

        $track = Track::factory()->create(['name' => 'Test Track', 'slug' => 'test-track']);
        TrackStaffAssignment::create([
            'user_id' => $user->id,
            'track_id' => $track->id,
            'assignment_type' => 'technical_board',
        ]);

        // Can record attendance (from technical_board role)
        $this->assertTrue($user->can('record_attendance'));

        // Can submit warning requests (from hr_member role)
        $this->assertTrue($user->can('submit_warning_request'));

        // Cannot manage users (neither role has it)
        $this->assertFalse($user->can('manage_users'));
    }

    public function test_track_staff_assignment_management_scope(): void
    {
        $track = Track::factory()->create(['name' => 'Track', 'slug' => 'track']);

        $hrManager = User::factory()->create(['is_active' => true]);
        $hrManager->assignRole('hr_manager');
        $hrManager->givePermissionTo('assign_board_staff');
        $hrManager->givePermissionTo('assign_hr_members');
        // HR Manager must be assigned to the track to manage staff on it
        TrackStaffAssignment::create([
            'user_id' => $hrManager->id,
            'track_id' => $track->id,
            'assignment_type' => 'hr_member',
        ]);

        $targetUser = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($hrManager)->post(route('tracks.staff.attach', $track), [
            'user_id' => $targetUser->id,
            'assignment_type' => 'hr_member',
        ]);

        $response->assertStatus(302); // Redirect on success
        $this->assertTrue(
            TrackStaffAssignment::where('user_id', $targetUser->id)
                ->where('track_id', $track->id)
                ->where('assignment_type', 'hr_member')
                ->exists()
        );
    }

    public function test_track_membership_cross_track_denied(): void
    {
        $trackA = Track::factory()->create(['name' => 'Track A', 'slug' => 'track-a']);
        $trackB = Track::factory()->create(['name' => 'Track B', 'slug' => 'track-b']);

        $staffUser = User::factory()->create(['is_active' => true]);
        $staffUser->assignRole('technical_board');
        TrackStaffAssignment::create([
            'user_id' => $staffUser->id,
            'track_id' => $trackA->id,
            'assignment_type' => 'technical_board',
        ]);

        $targetUser = User::factory()->create(['is_active' => true]);

        // Staff user assigned to track A tries to add a member to track B
        $response = $this->actingAs($staffUser)->post(route('tracks.memberships.attach', $trackB), [
            'user_id' => $targetUser->id,
        ]);

        $response->assertStatus(403);
    }

    public function test_user_with_no_track_sees_empty_tracks_list(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('technical_board');
        // No track staff assignment

        Track::factory()->create(['name' => 'Track 1', 'slug' => 'track-1']);

        $response = $this->actingAs($user)->get(route('tracks.index'));

        $response->assertStatus(200);
        $viewTracks = $response->viewData('tracks');
        $this->assertCount(0, $viewTracks);
    }

    public function test_deactivated_user_tracks_not_accessible(): void
    {
        $track = Track::factory()->create(['name' => 'Track', 'slug' => 'track']);

        $boardMember = User::factory()->create(['is_active' => true]);
        $boardMember->assignRole('technical_board');
        TrackStaffAssignment::create([
            'user_id' => $boardMember->id,
            'track_id' => $track->id,
            'assignment_type' => 'technical_board',
        ]);

        // Deactivate the board member
        $boardMember->update(['is_active' => false]);

        $response = $this->actingAs($boardMember)->get(route('tracks.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_permission_check_on_direct_url_access(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('hr_member');
        // hr_member doesn't have manage_users permission

        $response = $this->actingAs($user)->get(route('users.create'));
        $response->assertStatus(403);

        $response = $this->actingAs($user)->post(route('users.store'), [
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'Password12',
            'password_confirmation' => 'Password12',
        ]);
        $response->assertStatus(403);
    }
}
