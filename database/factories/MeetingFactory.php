<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Meeting>
 */
class MeetingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        $startsAt = Carbon::now()->addDays(rand(1, 30))->setHour(10)->setMinute(0)->setSecond(0);
        $endsAt = Carbon::parse($startsAt)->addHours(rand(1, 3));

        return [
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->sentence(),
            'track_id' => \App\Models\Track::factory(),
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'location' => $this->faker->randomElement(['Conference Room A', 'Conference Room B', 'Online', null]),
            'meeting_link' => $this->faker->randomElement(['https://meet.example.com/' . $this->faker->uuid(), null]),
            'organizer_id' => \App\Models\User::factory(),
            'agenda' => $this->faker->sentence(),
            'status' => \App\Models\Meeting::STATUS_SCHEDULED,
        ];
    }

    /**
     * Indicate that the meeting is ongoing.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function ongoing()
    {
        return $this->state(function (array $attributes) {
            return [
                'starts_at' => Carbon::now()->subHour(),
                'ends_at' => Carbon::now()->addHours(2),
                'status' => Meeting::STATUS_ONGOING,
            ];
        });
    }

    /**
     * Indicate that the meeting is completed.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function completed()
    {
        return $this->state(function (array $attributes) {
            return [
                'starts_at' => Carbon::now()->subDays(2),
                'ends_at' => Carbon::now()->subDays(2)->addHours(2),
                'status' => Meeting::STATUS_COMPLETED,
            ];
        });
    }
}
