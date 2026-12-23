<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_standard_roles_are_seeded(): void
    {
        $expected = [
            'bod',
            'campus_director',
            'vice_campus_director',
            'technical_high_board',
            'operational_high_board',
            'technical_board',
            'operational_board_manager',
            'operational_board_vice_manager',
            'hr_manager',
            'hr_member',
        ];

        $this->assertCount(count($expected), Role::all());

        foreach ($expected as $slug) {
            $this->assertTrue(Role::where('name', $slug)->where('guard_name', 'web')->exists(),
                "Role {$slug} should exist");
        }
    }

    public function test_permissions_are_seeded(): void
    {
        $expected = [
            'view_dashboard', 'manage_users', 'assign_roles', 'manage_tracks',
            'assign_track_members', 'assign_hr_members', 'assign_board_staff',
            'view_sessions', 'manage_sessions', 'record_attendance',
            'manage_adjustments', 'submit_warning_request', 'manage_warnings',
            'submit_termination_request', 'manage_termination_requests',
            'manage_meetings', 'view_audit_logs', 'export_reports',
        ];

        $this->assertCount(count($expected), Permission::all());

        foreach ($expected as $slug) {
            $this->assertTrue(Permission::where('name', $slug)->where('guard_name', 'web')->exists(),
                "Permission {$slug} should exist");
        }
    }

    public function test_leadership_roles_have_all_permissions(): void
    {
        foreach (['bod', 'campus_director', 'vice_campus_director'] as $roleSlug) {
            $role = Role::where('name', $roleSlug)->first();
            $this->assertNotNull($role);
            $this->assertSame(Permission::count(), $role->permissions->count(),
                "{$roleSlug} should have all permissions");
        }
    }

    public function test_hr_manager_does_not_inherit_leadership_permissions(): void
    {
        $hrManager = Role::where('name', 'hr_manager')->first();
        $bod = Role::where('name', 'bod')->first();

        $this->assertSame(Permission::count(), $bod->permissions->count());
        $this->assertLessThan(Permission::count(), $hrManager->permissions->count(),
            'HR Manager must not automatically receive all leadership permissions');
        $this->assertFalse($hrManager->hasPermissionTo('assign_roles'),
            'HR Manager must not assign roles (leadership privilege)');
        $this->assertFalse($hrManager->hasPermissionTo('manage_tracks'),
            'HR Manager must not manage tracks (leadership privilege)');
        $this->assertTrue($hrManager->hasPermissionTo('manage_termination_requests'));
    }

    public function test_board_roles_cannot_manage_users_or_assign_roles(): void
    {
        foreach (['technical_board', 'operational_board_manager', 'hr_member'] as $roleSlug) {
            $role = Role::where('name', $roleSlug)->first();
            $this->assertFalse($role->permissions->contains('manage_users'));
            $this->assertFalse($role->permissions->contains('assign_roles'));
        }
    }

    public function test_user_can_hold_roles_and_permissions_can_be_assigned(): void
    {
        $user = User::factory()->create();
        $user->assignRole('technical_board');
        $user->assignRole('hr_member');

        $this->assertTrue($user->hasRole('technical_board'));
        $this->assertTrue($user->hasRole('hr_member'));
        $this->assertTrue($user->hasAnyRole(['technical_board', 'bod']));
        $this->assertTrue($user->can('record_attendance'));
    }
}
