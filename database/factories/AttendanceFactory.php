<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'session_id' => \App\Models\Session::factory(),
            'user_id' => \App\Models\User::factory(),
            'status' => $this->faker->randomElement([
                Attendance::STATUS_PRESENT,
                Attendance::STATUS_ABSENT,
                Attendance::STATUS_LATE,
                Attendance::STATUS_EXCUSED,
            ]),
            'reason' => $this->faker->randomElement([null, null, 'Medical appointment', 'Family emergency', 'Transport issue']),
            'recorded_by' => \App\Models\User::factory(),
            'updated_by' => null,
        ];
    }

    /**
     * Indicate that the attendance is present.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function present()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => Attendance::STATUS_PRESENT,
                'reason' => null,
            ];
        });
    }

    /**
     * Indicate that the attendance is absent.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function absent()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => Attendance::STATUS_ABSENT,
                'reason' => null,
            ];
        });
    }
}
