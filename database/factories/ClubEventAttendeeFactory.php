<?php

namespace Database\Factories;

use App\Models\ClubEvent;
use App\Models\ClubEventAttendee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClubEventAttendee>
 */
class ClubEventAttendeeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'club_event_id' => ClubEvent::factory(),
            'user_id' => User::factory(),
            'status' => ClubEventAttendee::STATUS_GOING,
        ];
    }
}
