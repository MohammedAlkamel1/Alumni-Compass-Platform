<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MentorProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'years_experience' => $this->faker->numberBetween(2, 20),
            'hourly_rate_cents' => $this->faker->numberBetween(1000, 15000),
            'currency' => 'USD',
            'max_mentees' => $this->faker->numberBetween(1, 10),
            'accepting_new_mentees' => true,
            'approval_status' => 'approved',
            'approved_at' => now(),
        ];
    }
}
