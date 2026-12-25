<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Session;
use App\Models\Track;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 3 attendance tests.
 *
 * Covers: session creation/management, attendance recording, duplicate
 * prevention, attendance updates with change history, track-level access
 * control, self-approval prevention is not applicable here but scoped
 * access denial is tested.
 */
class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_leadership_can_view_all_sessions(): void
    {
        $bod = User::factory()->create(['is_active' => true]);
        $bod->assignRole('bod');

        Session::factory()->create(['title' => 'Session 1']);
        Session::factory()->create(['title' => 'Session 2']);

        $response = $this->actingAs($bod)->get(route('sessions.index'));

        $response->assertStatus(200);
        $viewSessions = $response->viewData('sessions');
        $this->assertCount(2, $viewSessions);
    }

    public function test_scoped_user_only_sees_sessions_in_assigned_track(): void
    {
        $trackA = Track::factory()->create(['name' => 'Track A', 'slug' => 'track-a']);
        $trackB = Track::factory()->create(['name' => 'Track B', 'slug' => 'track-b']);

        $boardMember = User::factory()->create(['is_active' => true]);
        $boardMember->assignRole('technical_board');
        \App\Models\TrackStaffAssignment::create([
            'user_id' => $boardMember->id,
            'track_id' => $trackA->id,
            'assignment_type' => 'technical_board',
        ]);

        Session::factory()->create(['track_id' => $trackA->id, 'title' => 'Session A']);
        Session::factory()->create(['track_id' => $trackB->id, 'title' => 'Session B']);

        $response = $this->actingAs($boardMember)->get(route('sessions.index'));

        $response->assertStatus(200);
        $viewSessions = $response->viewData('sessions');
        $titles = $viewSessions->pluck('title')->toArray();
        $this->assertContains('Session A', $titles);
        $this->assertNotContains('Session B', $titles);
    }

    public function test_user_with_no_track_sees_no_sessions(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('technical_board');
        // No track assignment

        Session::factory()->create(['title' => 'Session 1']);

        $response = $this->actingAs($user)->get(route('sessions.index'));

        $response->assertStatus(200);
        $viewSessions = $response->viewData('sessions');
        $this->assertCount(0, $viewSessions);
    }

    public function test_cross_track_session_access_denied(): void
    {
        $trackA = Track::factory()->create(['name' => 'Track A', 'slug' => 'track-a']);
        $trackB = Track::factory()->create(['name' => 'Track B', 'slug' => 'track-b']);

        $boardMember = User::factory()->create(['is_active' => true]);
        $boardMember->assignRole('technical_board');
        \App\Models\TrackStaffAssignment::create([
            'user_id' => $boardMember->id,
            'track_id' => $trackA->id,
            'assignment_type' => 'technical_board',
        ]);

        $sessionInTrackB = Session::factory()->create(['track_id' => $trackB->id, 'title' => 'Session B']);

        $response = $this->actingAs($boardMember)->get(route('sessions.show', $sessionInTrackB));

        $response->assertStatus(403);
    }

    public function test_leadership_can_create_session(): void
    {
        $bod = User::factory()->create(['is_active' => true]);
        $bod->assignRole('bod');

        $track = Track::factory()->create();

        $response = $this->actingAs($bod)->post(route('sessions.store'), [
            'track_id' => $track->id,
            'title' => 'Test Session',
            'description' => 'A test session',
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
            'status' => 'scheduled',
        ]);

        $response->assertRedirect(route('sessions.index'));
        $this->assertDatabaseHas('sessions', ['title' => 'Test Session', 'track_id' => $track->id]);
    }

    public function test_hr_member_can_record_attendance_in_assigned_track(): void
    {
        $track = Track::factory()->create(['name' => 'HR Track', 'slug' => 'hr-track']);

        $hrMember = User::factory()->create(['is_active' => true]);
        $hrMember->assignRole('hr_member');
        \App\Models\TrackStaffAssignment::create([
            'user_id' => $hrMember->id,
            'track_id' => $track->id,
            'assignment_type' => 'hr_member',
        ]);

        $session = Session::factory()->create(['track_id' => $track->id, 'status' => 'in_progress']);
        $member = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($hrMember)->post(route('sessions.attendance.store', $session), [
            'user_id' => $member->id,
            'status' => 'present',
            'reason' => null,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('attendances', [
            'session_id' => $session->id,
            'user_id' => $member->id,
            'status' => 'present',
        ]);
    }

    public function test_duplicate_attendance_prevented(): void
    {
        $track = Track::factory()->create();

        $hrMember = User::factory()->create(['is_active' => true]);
        $hrMember->assignRole('hr_member');
        \App\Models\TrackStaffAssignment::create([
            'user_id' => $hrMember->id,
            'track_id' => $track->id,
            'assignment_type' => 'hr_member',
        ]);

        $session = Session::factory()->create(['track_id' => $track->id, 'status' => 'in_progress']);
        $member = User::factory()->create(['is_active' => true]);

        // First attendance record
        $this->actingAs($hrMember)->post(route('sessions.attendance.store', $session), [
            'user_id' => $member->id,
            'status' => 'present',
            'reason' => null,
        ]);

        // Second attempt should fail (duplicate)
        $response = $this->actingAs($hrMember)->post(route('sessions.attendance.store', $session), [
            'user_id' => $member->id,
            'status' => 'absent',
            'reason' => null,
        ]);

        $response->assertSessionHasErrors('user_id');
        $this->assertDatabaseHas('attendances', [
            'session_id' => $session->id,
            'user_id' => $member->id,
            'status' => 'present',
        ]);
        // Should still be present, not changed to absent
        $this->assertDatabaseMissing('attendances', [
            'session_id' => $session->id,
            'user_id' => $member->id,
            'status' => 'absent',
        ]);
    }

    public function test_attendance_update_creates_change_history(): void
    {
        $track = Track::factory()->create();

        $hrMember = User::factory()->create(['is_active' => true]);
        $hrMember->assignRole('hr_member');
        \App\Models\TrackStaffAssignment::create([
            'user_id' => $hrMember->id,
            'track_id' => $track->id,
            'assignment_type' => 'hr_member',
        ]);

        $session = Session::factory()->create(['track_id' => $track->id, 'status' => 'in_progress']);
        $member = User::factory()->create(['is_active' => true]);

        // Record initial attendance
        $this->actingAs($hrMember)->post(route('sessions.attendance.store', $session), [
            'user_id' => $member->id,
            'status' => 'absent',
            'reason' => null,
        ]);

        $attendance = Attendance::where('session_id', $session->id)
            ->where('user_id', $member->id)
            ->first();

        // Update attendance with reason (correction)
        $response = $this->actingAs($hrMember)->patch(route('sessions.attendance.update', [$session, $attendance]), [
            'status' => 'present',
            'reason' => 'Member arrived late but was present',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'present',
            'reason' => 'Member arrived late but was present',
            'updated_by' => $hrMember->id,
        ]);

        // Change history should be recorded
        $this->assertDatabaseHas('attendance_change_histories', [
            'attendance_id' => $attendance->id,
            'changed_by' => $hrMember->id,
        ]);

        $history = \App\Models\AttendanceChangeHistory::where('attendance_id', $attendance->id)->first();
        $this->assertEquals('absent', $history->before['status']);
        $this->assertEquals('present', $history->after['status']);
    }

    public function test_attendance_update_requires_reason(): void
    {
        $track = Track::factory()->create();

        $hrMember = User::factory()->create(['is_active' => true]);
        $hrMember->assignRole('hr_member');
        \App\Models\TrackStaffAssignment::create([
            'user_id' => $hrMember->id,
            'track_id' => $track->id,
            'assignment_type' => 'hr_member',
        ]);

        $session = Session::factory()->create(['track_id' => $track->id, 'status' => 'in_progress']);
        $member = User::factory()->create(['is_active' => true]);

        $this->actingAs($hrMember)->post(route('sessions.attendance.store', $session), [
            'user_id' => $member->id,
            'status' => 'present',
            'reason' => null,
        ]);

        $attendance = Attendance::where('session_id', $session->id)
            ->where('user_id', $member->id)
            ->first();

        // Update without reason should fail
        $response = $this->actingAs($hrMember)->patch(route('sessions.attendance.update', [$session, $attendance]), [
            'status' => 'absent',
            'reason' => '',
        ]);

        $response->assertSessionHasErrors('reason');
        $this->assertDatabaseHas('attendances', [
            'id' => $attendance->id,
            'status' => 'present',
        ]);
    }

    public function test_cross_track_attendance_access_denied(): void
    {
        $trackA = Track::factory()->create(['name' => 'Track A', 'slug' => 'track-a']);
        $trackB = Track::factory()->create(['name' => 'Track B', 'slug' => 'track-b']);

        $boardMember = User::factory()->create(['is_active' => true]);
        $boardMember->assignRole('technical_board');
        \App\Models\TrackStaffAssignment::create([
            'user_id' => $boardMember->id,
            'track_id' => $trackA->id,
            'assignment_type' => 'technical_board',
        ]);

        $sessionInTrackB = Session::factory()->create(['track_id' => $trackB->id, 'status' => 'in_progress']);
        $member = User::factory()->create(['is_active' => true]);

        // Try to record attendance for track B session from track A board member
        $response = $this->actingAs($boardMember)->post(route('sessions.attendance.store', $sessionInTrackB), [
            'user_id' => $member->id,
            'status' => 'present',
            'reason' => null,
        ]);

        $response->assertStatus(403);
    }

    public function test_unauthenticated_access_denied(): void
    {
        $response = $this->get(route('sessions.index'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('sessions.create'));
        $response->assertRedirect(route('login'));

        $response = $this->post(route('sessions.store'), []);
        $response->assertRedirect(route('login'));
    }

    public function test_inactive_user_cannot_access_sessions(): void
    {
        $inactiveUser = User::factory()->create(['is_active' => false]);
        $inactiveUser->assignRole('bod');

        $response = $this->actingAs($inactiveUser)->get(route('sessions.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_attendance_statuses_are_valid(): void
    {
        $track = Track::factory()->create();

        $hrMember = User::factory()->create(['is_active' => true]);
        $hrMember->assignRole('hr_member');
        \App\Models\TrackStaffAssignment::create([
            'user_id' => $hrMember->id,
            'track_id' => $track->id,
            'assignment_type' => 'hr_member',
        ]);

        $session = Session::factory()->create(['track_id' => $track->id, 'status' => 'in_progress']);
        $member = User::factory()->create(['is_active' => true]);

        foreach (['present', 'absent', 'late', 'excused'] as $status) {
            $this->actingAs($hrMember)->post(route('sessions.attendance.store', $session), [
                'user_id' => $member->id,
                'status' => $status,
                'reason' => null,
            ]);

            $this->assertDatabaseHas('attendances', [
                'session_id' => $session->id,
                'user_id' => $member->id,
                'status' => $status,
            ]);

            // Delete to test next status
            Attendance::where('session_id', $session->id)
                ->where('user_id', $member->id)
                ->delete();
        }
    }

    public function test_hr_member_cannot_record_attendance_outside_assigned_track(): void
    {
        $trackA = Track::factory()->create(['name' => 'Track A', 'slug' => 'track-a']);
        $trackB = Track::factory()->create(['name' => 'Track B', 'slug' => 'track-b']);

        $hrMember = User::factory()->create(['is_active' => true]);
        $hrMember->assignRole('hr_member');
        // Only assigned to track A
        \App\Models\TrackStaffAssignment::create([
            'user_id' => $hrMember->id,
            'track_id' => $trackA->id,
            'assignment_type' => 'hr_member',
        ]);

        $sessionInTrackB = Session::factory()->create(['track_id' => $trackB->id, 'status' => 'in_progress']);
        $member = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($hrMember)->post(route('sessions.attendance.store', $sessionInTrackB), [
            'user_id' => $member->id,
            'status' => 'present',
            'reason' => null,
        ]);

        $response->assertStatus(403);
    }
}
