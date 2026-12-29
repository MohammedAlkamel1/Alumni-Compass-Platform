<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ConversationParticipantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'last_read_at' => $this->faker->dateTimeThisMonth(),
        ];
    }
}
