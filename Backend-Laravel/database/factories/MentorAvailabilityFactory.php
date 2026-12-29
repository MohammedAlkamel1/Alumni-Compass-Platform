<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MentorAvailabilityFactory extends Factory
{
    public function definition(): array
    {
        return [
            'day_of_week' => $this->faker->numberBetween(1, 7),
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'timezone' => 'Asia/Aden',
            'is_active' => true,
        ];
    }
}
