<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Session>
 */
class SessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $startsAt = Carbon::now()->addDays(rand(1, 30))->setHour(9)->setMinute(0)->setSecond(0);
        $endsAt = Carbon::parse($startsAt)->addHours(rand(1, 4));

        return [
            'track_id' => \App\Models\Track::factory(),
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'location' => $this->faker->randomElement(['Room A', 'Room B', 'Online', null]),
            'meeting_link' => $this->faker->randomElement(['https://meet.example.com/' . $this->faker->uuid(), null]),
            'created_by' => \App\Models\User::factory(),
            'attendance_monitor_id' => null,
            'status' => \App\Models\Session::STATUS_SCHEDULED,
        ];
    }

    /**
     * Indicate that the session is in progress.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function inProgress()
    {
        return $this->state(function (array $attributes) {
            return [
                'starts_at' => Carbon::now()->subHour(),
                'ends_at' => Carbon::now()->addHours(2),
                'status' => Session::STATUS_IN_PROGRESS,
            ];
        });
    }

    /**
     * Indicate that the session is completed.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function completed()
    {
        return $this->state(function (array $attributes) {
            return [
                'starts_at' => Carbon::now()->subDays(2),
                'ends_at' => Carbon::now()->subDays(2)->addHours(3),
                'status' => Session::STATUS_COMPLETED,
            ];
        });
    }
}
