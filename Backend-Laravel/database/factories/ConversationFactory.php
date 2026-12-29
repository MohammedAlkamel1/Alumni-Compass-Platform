<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ConversationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => 'direct',
            'last_message_at' => $this->faker->dateTimeThisMonth(),
        ];
    }
}
