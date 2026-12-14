<?php

namespace Database\Factories;

use App\Models\Club;
use App\Models\ClubJoinRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClubJoinRequest>
 */
class ClubJoinRequestFactory extends Factory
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
            'user_id' => User::factory(),
            'status' => ClubJoinRequest::STATUS_PENDING,
        ];
    }

    public function rejected(?\DateTimeInterface $at = null): static
    {
        return $this->state(fn () => [
            'status' => ClubJoinRequest::STATUS_REJECTED,
            'decided_at' => $at ?? now(),
        ]);
    }
}
