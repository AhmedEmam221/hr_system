<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Seeds the standard HRMS roles. Idempotent: re-running does not duplicate roles.
 */
class RoleSeeder extends Seeder
{
    /**
     * All standard roles keyed by slug -> display name.
     *
     * @var array<string, string>
     */
    public const ROLES = [
        'bod' => 'BOD',
        'campus_director' => 'Campus Director',
        'vice_campus_director' => 'Vice Campus Director',
        'technical_high_board' => 'Technical High Board',
        'operational_high_board' => 'Operational High Board',
        'technical_board' => 'Technical Board / Instructor',
        'operational_board_manager' => 'Operational Board / Manager',
        'operational_board_vice_manager' => 'Operational Board / Vice Manager',
        'hr_manager' => 'HR Manager',
        'hr_member' => 'HR Member',
    ];

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        foreach (self::ROLES as $slug => $name) {
            Role::firstOrCreate(
                ['name' => $slug, 'guard_name' => 'web'],
                ['name' => $slug]
            );
        }
    }
}
