<?php

namespace Tests\Feature;

use App\Models\MemberAdjustment;
use App\Models\Session;
use App\Models\TerminationRequest;
use App\Models\Track;
use App\Models\User;
use App\Models\Warning;
use App\Models\WarningRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 4 adjustment and disciplinary workflow tests.
 *
 * Covers: bonuses/minuses, warning requests and approval, termination
 * requests and approval, self-approval prevention, audit logging,
 * track-level access control.
 */
class AdjustmentAndDisciplinaryTest extends TestCase
{
    use RefreshDatabase;

    /** @var User */
    protected $bod;

    /** @var User */
    protected $hrManager;

    /** @var User */
    protected $hrMember;

    /** @var User */
    protected $boardMember;

    /** @var Track */
    protected $track;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->bod = User::factory()->create(['is_active' => true]);
        $this->bod->assignRole('bod');

        $this->hrManager = User::factory()->create(['is_active' => true]);
        $this->hrManager->assignRole('hr_manager');
        $this->hrManager->givePermissionTo('manage_users');
        $this->hrManager->givePermissionTo('manage_warnings');
        $this->hrManager->givePermissionTo('manage_termination_requests');
        $this->hrManager->givePermissionTo('manage_adjustments');

        $this->hrMember = User::factory()->create(['is_active' => true]);
        $this->hrMember->assignRole('hr_member');

        $this->boardMember = User::factory()->create(['is_active' => true]);
        $this->boardMember->assignRole('technical_board');

        $this->track = Track::factory()->create(['name' => 'Test Track', 'slug' => 'test-track']);

        // Assign HR Member and Board Member to the track
        \App\Models\TrackStaffAssignment::create([
            'user_id' => $this->hrMember->id,
            'track_id' => $this->track->id,
            'assignment_type' => 'hr_member',
        ]);
        \App\Models\TrackStaffAssignment::create([
            'user_id' => $this->boardMember->id,
            'track_id' => $this->track->id,
            'assignment_type' => 'technical_board',
        ]);
        // HR Manager assigned to track for scoped access
        \App\Models\TrackStaffAssignment::create([
            'user_id' => $this->hrManager->id,
            'track_id' => $this->track->id,
            'assignment_type' => 'hr_member',
        ]);
    }

    public function test_leadership_can_create_adjustment(): void
    {
        $member = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($this->bod)->post(route('adjustments.store'), [
            'user_id' => $member->id,
            'track_id' => $this->track->id,
            'type' => 'bonus',
            'points' => 10,
            'reason' => 'Excellent performance',
            'effective_date' => today(),
        ]);

        $response->assertRedirect(route('adjustments.index'));
        $this->assertDatabaseHas('member_adjustments', [
            'user_id' => $member->id,
            'track_id' => $this->track->id,
            'type' => 'bonus',
            'points' => 10,
        ]);
    }

    public function test_adjustment_total_is_calculated_from_transactions(): void
    {
        $member = User::factory()->create(['is_active' => true]);

        MemberAdjustment::create([
            'user_id' => $member->id,
            'track_id' => $this->track->id,
            'type' => 'bonus',
            'points' => 50,
            'reason' => 'Bonus',
            'effective_date' => today(),
            'created_by' => $this->bod->id,
        ]);
        MemberAdjustment::create([
            'user_id' => $member->id,
            'track_id' => $this->track->id,
            'type' => 'minus',
            'points' => 20,
            'reason' => 'Penalty',
            'effective_date' => today(),
            'created_by' => $this->bod->id,
        ]);

        $this->assertEquals(30, MemberAdjustment::where('user_id', $member->id)
            ->whereNull('deleted_at')
            ->get()
            ->sum(fn ($a) => $a->type === 'bonus' ? $a->points : -$a->points));
    }

    public function test_adjustment_reversal_creates_opposite_entry(): void
    {
        $member = User::factory()->create(['is_active' => true]);

        $adj = MemberAdjustment::create([
            'user_id' => $member->id,
            'track_id' => $this->track->id,
            'type' => 'bonus',
            'points' => 100,
            'reason' => 'Original',
            'effective_date' => today(),
            'created_by' => $this->bod->id,
        ]);

        $response = $this->actingAs($this->bod)->patch(route('adjustments.reverse', $adj), [
            'reason' => 'Error correction',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('member_adjustments', [
            'user_id' => $member->id,
            'track_id' => $this->track->id,
            'type' => 'minus',
            'points' => 100,
            'reversal_of' => $adj->id,
        ]);
        // Original should still exist (soft delete not applied)
        $this->assertDatabaseHas('member_adjustments', ['id' => $adj->id]);
    }

    public function test_hr_member_can_submit_warning_request(): void
    {
        $target = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($this->hrMember)->post(route('warning_requests.store'), [
            'target_user_id' => $target->id,
            'track_id' => $this->track->id,
            'reason' => 'Repeated policy violations',
        ]);

        $response->assertRedirect(route('warning_requests.index'));
        $this->assertDatabaseHas('warning_requests', [
            'target_user_id' => $target->id,
            'track_id' => $this->track->id,
            'status' => 'pending',
        ]);
    }

    public function test_hr_manager_can_approve_warning_request(): void
    {
        $target = User::factory()->create(['is_active' => true]);

        $request = WarningRequest::create([
            'target_user_id' => $target->id,
            'track_id' => $this->track->id,
            'reason' => 'Violation',
            'submitted_by' => $this->hrMember->id,
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($this->hrManager)->patch(route('warning_requests.review', $request), [
            'decision' => 'approved',
            'decision_reason' => 'Evidence reviewed',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('warning_requests', [
            'id' => $request->id,
            'status' => 'approved',
            'reviewer_id' => $this->hrManager->id,
        ]);
        // An official warning record should be created
        $this->assertDatabaseHas('warnings', [
            'target_user_id' => $target->id,
            'track_id' => $this->track->id,
            'source_request_id' => $request->id,
        ]);
    }

    public function test_hr_manager_can_reject_warning_request(): void
    {
        $target = User::factory()->create(['is_active' => true]);

        $request = WarningRequest::create([
            'target_user_id' => $target->id,
            'track_id' => $this->track->id,
            'reason' => 'Violation',
            'submitted_by' => $this->hrMember->id,
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->hrManager)->patch(route('warning_requests.review', $request), [
            'decision' => 'rejected',
            'decision_reason' => 'Insufficient evidence',
        ]);

        $this->assertDatabaseHas('warning_requests', [
            'id' => $request->id,
            'status' => 'rejected',
        ]);
        // No warning record should be created for rejected request
        $this->assertDatabaseMissing('warnings', ['source_request_id' => $request->id]);
    }

    public function test_user_cannot_approve_own_warning_request(): void
    {
        $target = User::factory()->create(['is_active' => true]);

        $request = WarningRequest::create([
            'target_user_id' => $target->id,
            'track_id' => $this->track->id,
            'reason' => 'Violation',
            'submitted_by' => $this->hrManager->id,
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        // HR Manager tries to approve their own request
        $response = $this->actingAs($this->hrManager)->patch(route('warning_requests.review', $request), [
            'decision' => 'approved',
            'decision_reason' => 'Self approval',
        ]);

        $response->assertSessionHasErrors();
        $this->assertDatabaseHas('warning_requests', [
            'id' => $request->id,
            'status' => 'pending',
        ]);
    }

    public function test_hr_member_cannot_finalize_warning(): void
    {
        // HR Member should not be able to directly create warnings
        // (warnings are created only through approval flow)
        $response = $this->actingAs($this->hrMember)->get(route('warnings.index'));
        $response->assertStatus(403);
    }

    public function test_termination_request_submission(): void
    {
        $target = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($this->boardMember)->post(route('termination_requests.store'), [
            'target_user_id' => $target->id,
            'track_id' => $this->track->id,
            'reason' => 'Gross misconduct',
            'evidence_summary' => 'Documented incidents',
            'requested_effective_date' => today()->addDays(7),
        ]);

        $response->assertRedirect(route('termination_requests.index'));
        $this->assertDatabaseHas('termination_requests', [
            'target_user_id' => $target->id,
            'track_id' => $this->track->id,
            'status' => 'pending',
        ]);
    }

    public function test_hr_manager_can_approve_termination_request(): void
    {
        $target = User::factory()->create(['is_active' => true]);

        $request = TerminationRequest::create([
            'target_user_id' => $target->id,
            'track_id' => $this->track->id,
            'reason' => 'Gross misconduct',
            'submitted_by' => $this->boardMember->id,
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($this->hrManager)->patch(route('termination_requests.review', $request), [
            'decision' => 'approved',
            'decision_reason' => 'Approved after review',
            'effective_termination_date' => today()->addDays(14),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('termination_requests', [
            'id' => $request->id,
            'status' => 'approved',
            'reviewer_id' => $this->hrManager->id,
        ]);
        // Member should NOT be immediately deactivated
        $this->assertTrue($target->fresh()->isActive());
    }

    public function test_user_cannot_approve_own_termination_request(): void
    {
        $target = User::factory()->create(['is_active' => true]);

        $request = TerminationRequest::create([
            'target_user_id' => $target->id,
            'track_id' => $this->track->id,
            'reason' => 'Misconduct',
            'submitted_by' => $this->hrManager->id,
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        $response = $this->actingAs($this->hrManager)->patch(route('termination_requests.review', $request), [
            'decision' => 'approved',
            'decision_reason' => 'Self approval attempt',
        ]);

        $response->assertSessionHasErrors();
        $this->assertDatabaseHas('termination_requests', [
            'id' => $request->id,
            'status' => 'pending',
        ]);
    }

    public function test_cross_track_warning_request_denied(): void
    {
        $otherTrack = Track::factory()->create(['name' => 'Other Track', 'slug' => 'other-track']);
        $target = User::factory()->create(['is_active' => true]);

        // HR Member assigned to track A tries to submit warning for track B
        $response = $this->actingAs($this->hrMember)->post(route('warning_requests.store'), [
            'target_user_id' => $target->id,
            'track_id' => $otherTrack->id,
            'reason' => 'Cross-track violation',
        ]);

        $response->assertStatus(403);
    }

    public function test_cross_track_termination_request_denied(): void
    {
        $otherTrack = Track::factory()->create(['name' => 'Other Track', 'slug' => 'other-track']);
        $target = User::factory()->create(['is_active' => true]);

        $response = $this->actingAs($this->boardMember)->post(route('termination_requests.store'), [
            'target_user_id' => $target->id,
            'track_id' => $otherTrack->id,
            'reason' => 'Cross-track termination',
        ]);

        $response->assertStatus(403);
    }

    public function test_audit_log_created_for_adjustment(): void
    {
        $member = User::factory()->create(['is_active' => true]);

        $this->actingAs($this->bod)->post(route('adjustments.store'), [
            'user_id' => $member->id,
            'track_id' => $this->track->id,
            'type' => 'bonus',
            'points' => 25,
            'reason' => 'Test audit',
            'effective_date' => today(),
        ]);

        $adjustment = MemberAdjustment::where('user_id', $member->id)->first();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'adjustment.created',
            'entity_type' => MemberAdjustment::class,
            'entity_id' => $adjustment->id,
            'actor_user_id' => $this->bod->id,
        ]);
    }

    public function test_audit_log_created_for_warning_approval(): void
    {
        $target = User::factory()->create(['is_active' => true]);

        $request = WarningRequest::create([
            'target_user_id' => $target->id,
            'track_id' => $this->track->id,
            'reason' => 'Violation',
            'submitted_by' => $this->hrMember->id,
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->hrManager)->patch(route('warning_requests.review', $request), [
            'decision' => 'approved',
            'decision_reason' => 'Approved',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'warning_request.approved',
            'entity_type' => WarningRequest::class,
            'entity_id' => $request->id,
            'actor_user_id' => $this->hrManager->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'warning.created',
            'entity_type' => Warning::class,
        ]);
    }

    public function test_audit_log_created_for_termination_approval(): void
    {
        $target = User::factory()->create(['is_active' => true]);

        $request = TerminationRequest::create([
            'target_user_id' => $target->id,
            'track_id' => $this->track->id,
            'reason' => 'Misconduct',
            'submitted_by' => $this->boardMember->id,
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->hrManager)->patch(route('termination_requests.review', $request), [
            'decision' => 'approved',
            'decision_reason' => 'Approved',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'termination_request.approved',
            'entity_type' => TerminationRequest::class,
            'entity_id' => $request->id,
            'actor_user_id' => $this->hrManager->id,
        ]);
    }

    public function test_termination_does_not_immediately_deactivate_member(): void
    {
        $target = User::factory()->create(['is_active' => true]);

        $request = TerminationRequest::create([
            'target_user_id' => $target->id,
            'track_id' => $this->track->id,
            'reason' => 'Misconduct',
            'submitted_by' => $this->boardMember->id,
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        // Submit request - member should still be active
        $this->assertTrue($target->fresh()->isActive());

        // Approve request - member should still be active (effective date in future)
        $this->actingAs($this->hrManager)->patch(route('termination_requests.review', $request), [
            'decision' => 'approved',
            'decision_reason' => 'Approved',
            'effective_termination_date' => today()->addDays(30),
        ]);

        $this->assertTrue($target->fresh()->isActive());
    }

    public function test_unauthenticated_access_denied(): void
    {
        $response = $this->get(route('adjustments.index'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('warning_requests.index'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('termination_requests.index'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('warnings.index'));
        $response->assertRedirect(route('login'));

        $response = $this->get(route('audit_logs.index'));
        $response->assertRedirect(route('login'));
    }
}
