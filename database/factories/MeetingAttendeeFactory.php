<?php

namespace Database\Factories;

use App\Models\MeetingAttendee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\MeetingAttendee>
 */
class MeetingAttendeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'meeting_id' => \App\Models\Meeting::factory(),
            'user_id' => \App\Models\User::factory(),
            'status' => $this->faker->randomElement([
                MeetingAttendee::STATUS_INVITED,
                MeetingAttendee::STATUS_ATTENDED,
                MeetingAttendee::STATUS_ABSENT,
                MeetingAttendee::STATUS_EXCUSED,
            ]),
            'responded_at' => $this->faker->randomElement([null, now()]),
        ];
    }

    /**
     * Indicate that the attendee is invited.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function invited()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => MeetingAttendee::STATUS_INVITED,
                'responded_at' => null,
            ];
        });
    }

    /**
     * Indicate that the attendee attended.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function attended()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => MeetingAttendee::STATUS_ATTENDED,
                'responded_at' => now(),
            ];
        });
    }
}
