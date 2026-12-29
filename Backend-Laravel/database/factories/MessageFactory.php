<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'body' => $this->faker->paragraph(),
            'message_type' => 'text',
            'read_at' => $this->faker->boolean(70) ? now() : null,
        ];
    }
}
