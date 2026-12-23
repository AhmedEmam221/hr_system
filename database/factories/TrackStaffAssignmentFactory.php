<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TrackStaffAssignment>
 */
class TrackStaffAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'user_id' => \App\Models\User::factory(),
            'track_id' => \App\Models\Track::factory(),
            'assignment_type' => $this->faker->randomElement([
                'technical_high_board',
                'operational_high_board',
                'technical_board',
                'operational_board_manager',
                'operational_board_vice_manager',
                'hr_member',
            ]),
        ];
    }
}
