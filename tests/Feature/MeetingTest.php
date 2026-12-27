<?php

namespace Tests\Feature;

use App\Models\Meeting;
use App\Models\MeetingAttendee;
use App\Models\Track;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5 meeting tests.
 *
 * Covers: meeting creation/management, attendee management,
 * track-level access control, org-wide meetings.
 */
class MeetingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->bod = User::factory()->create(['is_active' => true]);
        $this->bod->assignRole('bod');

        $this->hrManager = User::factory()->create(['is_active' => true]);
        $this->hrManager->assignRole('hr_manager');
        $this->hrManager->givePermissionTo('manage_meetings');

        $this->track = Track::factory()->create(['name' => 'Test Track', 'slug' => 'test-track']);

        $this->trackUser = User::factory()->create(['is_active' => true]);
        $this->trackUser->assignRole('technical_board');
        \App\Models\TrackStaffAssignment::create([
            'user_id' => $this->trackUser->id,
            'track_id' => $this->track->id,
            'assignment_type' => 'technical_board',
        ]);

        $this->otherTrack = Track::factory()->create(['name' => 'Other Track', 'slug' => 'other-track']);
    }

    public function test_leadership_can_view_all_meetings(): void
    {
        Meeting::factory()->create(['title' => 'Meeting 1']);
        Meeting::factory()->create(['title' => 'Meeting 2']);

        $response = $this->actingAs($this->bod)->get(route('meetings.index'));

        $response->assertStatus(200);
        $viewMeetings = $response->viewData('meetings');
        $this->assertCount(2, $viewMeetings);
    }

    public function test_scoped_user_only_sees_meetings_in_assigned_track(): void
    {
        Meeting::factory()->create(['title' => 'Track Meeting', 'track_id' => $this->track->id]);
        Meeting::factory()->create(['title' => 'Other Meeting', 'track_id' => $this->otherTrack->id]);
        Meeting::factory()->create(['title' => 'Org Meeting', 'track_id' => null]);

        $response = $this->actingAs($this->trackUser)->get(route('meetings.index'));

        $response->assertStatus(200);
        $viewMeetings = $response->viewData('meetings');
        $titles = $viewMeetings->pluck('title')->toArray();
        $this->assertContains('Track Meeting', $titles);
        $this->assertContains('Org Meeting', $titles);
        $this->assertNotContains('Other Meeting', $titles);
    }

    public function test_leadership_can_create_meeting(): void
    {
        $response = $this->actingAs($this->bod)->post(route('meetings.store'), [
            'title' => 'Test Meeting',
            'description' => 'A test meeting',
            'track_id' => $this->track->id,
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
            'location' => 'Room A',
            'organizer_id' => $this->bod->id,
            'status' => 'scheduled',
        ]);

        $response->assertRedirect(route('meetings.index'));
        $this->assertDatabaseHas('meetings', [
            'title' => 'Test Meeting',
            'track_id' => $this->track->id,
        ]);
    }

    public function test_scoped_user_can_create_meeting_in_assigned_track(): void
    {
        $response = $this->actingAs($this->trackUser)->post(route('meetings.store'), [
            'title' => 'Track Meeting',
            'track_id' => $this->track->id,
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->addHours(1)->format('Y-m-d H:i:s'),
            'organizer_id' => $this->trackUser->id,
            'status' => 'scheduled',
        ]);

        $response->assertRedirect(route('meetings.index'));
        $this->assertDatabaseHas('meetings', [
            'title' => 'Track Meeting',
            'track_id' => $this->track->id,
        ]);
    }

    public function test_scoped_user_cannot_create_meeting_in_other_track(): void
    {
        $response = $this->actingAs($this->trackUser)->post(route('meetings.store'), [
            'title' => 'Other Track Meeting',
            'track_id' => $this->otherTrack->id,
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->addHours(1)->format('Y-m-d H:i:s'),
            'organizer_id' => $this->trackUser->id,
            'status' => 'scheduled',
        ]);

        $response->assertStatus(403);
    }

    public function test_any_user_can_create_org_wide_meeting(): void
    {
        $response = $this->actingAs($this->trackUser)->post(route('meetings.store'), [
            'title' => 'Org Meeting',
            'track_id' => null,
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->addHours(1)->format('Y-m-d H:i:s'),
            'organizer_id' => $this->trackUser->id,
            'status' => 'scheduled',
        ]);

        $response->assertRedirect(route('meetings.index'));
        $this->assertDatabaseHas('meetings', [
            'title' => 'Org Meeting',
            'track_id' => null,
        ]);
    }

    public function test_can_view_meeting_details(): void
    {
        $meeting = Meeting::factory()->create([
            'title' => 'Test Meeting',
            'track_id' => $this->track->id,
            'organizer_id' => $this->trackUser->id,
        ]);

        $response = $this->actingAs($this->trackUser)->get(route('meetings.show', $meeting));

        $response->assertStatus(200);
        $response->assertSee('Test Meeting');
    }

    public function test_cannot_view_meeting_in_other_track(): void
    {
        $meeting = Meeting::factory()->create([
            'title' => 'Other Meeting',
            'track_id' => $this->otherTrack->id,
            'organizer_id' => $this->trackUser->id,
        ]);

        $response = $this->actingAs($this->trackUser)->get(route('meetings.show', $meeting));

        $response->assertStatus(403);
    }

    public function test_can_add_attendee_to_meeting(): void
    {
        $meeting = Meeting::factory()->create([
            'track_id' => $this->track->id,
            'organizer_id' => $this->trackUser->id,
        ]);
        $attendee = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($this->trackUser)->post(route('meetings.attendees.store', $meeting), [
            'user_id' => $attendee->id,
            'status' => 'invited',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('meeting_attendees', [
            'meeting_id' => $meeting->id,
            'user_id' => $attendee->id,
            'status' => 'invited',
        ]);
    }

    public function test_can_update_attendee_status(): void
    {
        $meeting = Meeting::factory()->create([
            'track_id' => $this->track->id,
            'organizer_id' => $this->trackUser->id,
        ]);
        $attendee = MeetingAttendee::factory()->create([
            'meeting_id' => $meeting->id,
            'user_id' => User::factory()->create()->id,
            'status' => 'invited',
        ]);

        $response = $this->actingAs($this->trackUser)->patch(route('meetings.attendees.update', [$meeting, $attendee]), [
            'status' => 'attended',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('meeting_attendees', [
            'id' => $attendee->id,
            'status' => 'attended',
        ]);
    }

    public function test_attendee_can_update_own_status(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $meeting = Meeting::factory()->create([
            'track_id' => $this->track->id,
            'organizer_id' => $this->trackUser->id,
        ]);
        $attendee = MeetingAttendee::factory()->create([
            'meeting_id' => $meeting->id,
            'user_id' => $user->id,
            'status' => 'invited',
        ]);

        $response = $this->actingAs($user)->patch(route('meetings.attendees.update', [$meeting, $attendee]), [
            'status' => 'attended',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('meeting_attendees', [
            'id' => $attendee->id,
            'status' => 'attended',
        ]);
    }

    public function test_cannot_add_attendee_to_meeting_in_other_track(): void
    {
        $meeting = Meeting::factory()->create([
            'track_id' => $this->otherTrack->id,
            'organizer_id' => $this->trackUser->id,
        ]);
        $attendee = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($this->trackUser)->post(route('meetings.attendees.store', $meeting), [
            'user_id' => $attendee->id,
            'status' => 'invited',
        ]);

        $response->assertStatus(403);
    }

    public function test_unauthenticated_access_denied(): void
    {
        $response = $this->get(route('meetings.index'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('meetings.create'));
        $response->assertRedirect(route('login'));

        $response = $this->post(route('meetings.store'), []);
        $response->assertRedirect(route('login'));
    }

    public function test_inactive_user_cannot_access_meetings(): void
    {
        $inactiveUser = User::factory()->create(['is_active' => false]);
        $inactiveUser->assignRole('bod');

        $response = $this->actingAs($inactiveUser)->get(route('meetings.index'));
        $response->assertRedirect(route('login'));
    }
}
