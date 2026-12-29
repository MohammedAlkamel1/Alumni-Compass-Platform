<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class UserNotificationFactory extends Factory
{
    public function definition(): array
    {
        $isRead = $this->faker->boolean();

        return [
            'type' => $this->faker->randomElement(['booking_confirmed', 'booking_cancelled', 'reminder', 'system', 'ai_recommendation']),
            'channel' => 'in_app',
            'title' => $this->faker->sentence(),
            'body' => $this->faker->paragraph(),
            'is_read' => $isRead,
            'read_at' => $isRead ? now() : null,
            'sent_at' => now(),
        ];
    }
}
