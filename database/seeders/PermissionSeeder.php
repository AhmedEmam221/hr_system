<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Seeds permissions and grants them to roles according to docs/ROLE_PERMISSION_MATRIX.md.
 * Idempotent: re-running does not duplicate permissions or role grants.
 */
class PermissionSeeder extends Seeder
{
    /**
     * All system permissions.
     *
     * @var array<string, string>
     */
    public const PERMISSIONS = [
        'view_dashboard' => 'View dashboard',
        'manage_users' => 'Manage users',
        'assign_roles' => 'Assign roles to users',
        'manage_tracks' => 'Manage tracks',
        'assign_track_members' => 'Assign track members',
        'assign_hr_members' => 'Assign HR members to tracks',
        'assign_board_staff' => 'Assign board members and managers to tracks',
        'view_sessions' => 'View sessions',
        'manage_sessions' => 'Manage sessions',
        'record_attendance' => 'Record attendance',
        'manage_adjustments' => 'Manage bonuses and minuses',
        'submit_warning_request' => 'Submit warning requests',
        'manage_warnings' => 'Manage warnings',
        'submit_termination_request' => 'Submit termination requests',
        'manage_termination_requests' => 'Manage termination requests',
        'manage_meetings' => 'Manage meetings',
        'view_audit_logs' => 'View audit logs',
        'export_reports' => 'Export reports',
    ];

    public const ALL = [
        'view_dashboard',
        'manage_users',
        'assign_roles',
        'manage_tracks',
        'assign_track_members',
        'assign_hr_members',
        'assign_board_staff',
        'view_sessions',
        'manage_sessions',
        'record_attendance',
        'manage_adjustments',
        'submit_warning_request',
        'manage_warnings',
        'submit_termination_request',
        'manage_termination_requests',
        'manage_meetings',
        'view_audit_logs',
        'export_reports',
    ];

    /**
     * Permissions granted to each role (by role slug).
     *
     * @var array<string, string[]>
     */
    public const ROLE_PERMISSIONS = [
        'bod' => self::ALL,
        'campus_director' => self::ALL,
        'vice_campus_director' => self::ALL,
        'technical_high_board' => [
            'view_dashboard', 'view_sessions', 'manage_sessions', 'record_attendance',
            'manage_adjustments', 'manage_warnings', 'submit_termination_request',
            'manage_meetings', 'export_reports',
        ],
        'operational_high_board' => [
            'view_dashboard', 'view_sessions', 'manage_sessions', 'record_attendance',
            'manage_adjustments', 'manage_warnings', 'submit_termination_request',
            'manage_meetings', 'export_reports',
        ],
        'technical_board' => [
            'view_dashboard', 'view_sessions', 'manage_sessions', 'record_attendance',
            'manage_adjustments', 'manage_warnings', 'submit_termination_request',
            'manage_meetings',
        ],
        'operational_board_manager' => [
            'view_dashboard', 'view_sessions', 'manage_sessions', 'record_attendance',
            'manage_adjustments', 'manage_warnings', 'submit_termination_request',
            'manage_meetings',
        ],
        'operational_board_vice_manager' => [
            'view_dashboard', 'view_sessions', 'manage_sessions', 'record_attendance',
            'manage_adjustments', 'manage_warnings', 'submit_termination_request',
            'manage_meetings',
        ],
        'hr_manager' => [
            'view_dashboard', 'manage_users', 'assign_track_members', 'assign_hr_members',
            'assign_board_staff', 'manage_adjustments', 'submit_warning_request',
            'manage_warnings', 'submit_termination_request', 'manage_termination_requests',
            'manage_meetings', 'view_audit_logs', 'export_reports',
        ],
        'hr_member' => [
            'view_dashboard', 'view_sessions', 'record_attendance', 'manage_adjustments',
            'submit_warning_request', 'submit_termination_request', 'manage_meetings',
        ],
    ];

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        foreach (self::PERMISSIONS as $slug => $description) {
            Permission::firstOrCreate(
                ['name' => $slug, 'guard_name' => 'web'],
                ['name' => $slug]
            );
        }

        foreach (self::ROLE_PERMISSIONS as $roleSlug => $permissions) {
            $role = Role::where('name', $roleSlug)->where('guard_name', 'web')->first();
            if (! $role) {
                continue;
            }
            $role->syncPermissions($permissions);
        }
    }
}
