<?php

namespace Database\Factories;

use App\Models\Club;
use App\Models\ClubEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClubEvent>
 */
class ClubEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'club_id' => Club::factory(),
            'creator_id' => User::factory(),
            'title' => 'Treino '.$this->faker->words(2, true),
            'description' => $this->faker->sentence(),
            'starts_at' => now()->addDays(3),
            'location_name' => $this->faker->streetName(),
            'latitude' => null,
            'longitude' => null,
            'distance_km' => 5,
            'pace_note' => '6:00 min/km',
            'status' => ClubEvent::STATUS_SCHEDULED,
        ];
    }
}
