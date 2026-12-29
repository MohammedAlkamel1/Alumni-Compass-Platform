<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class BookingEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'event_type' => $this->faker->randomElement(['created', 'confirmed', 'cancelled', 'completed']),
            'payload' => json_encode(['note' => $this->faker->sentence()]),
        ];
    }
}
