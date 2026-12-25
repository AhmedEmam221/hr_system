<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AttendanceChangeHistory>
 */
class AttendanceChangeHistoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'attendance_id' => \App\Models\Attendance::factory(),
            'changed_by' => \App\Models\User::factory(),
            'before' => ['status' => 'absent', 'reason' => null],
            'after' => ['status' => 'present', 'reason' => 'Updated'],
            'reason' => $this->faker->sentence(),
        ];
    }
}
