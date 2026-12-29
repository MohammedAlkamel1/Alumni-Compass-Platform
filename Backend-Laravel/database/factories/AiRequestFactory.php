<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AiRequestFactory extends Factory
{
    public function definition(): array
    {
        $op = $this->faker->randomElement(['recommend', 'cv/analyze']);

        return [
            'provider' => 'fastapi',
            'operation' => $op,
            'status' => $this->faker->randomElement(['completed', 'completed', 'completed', 'failed']),
            'latency_ms' => $this->faker->numberBetween(100, 3000),
            'processed_at' => now(),
        ];
    }
}
