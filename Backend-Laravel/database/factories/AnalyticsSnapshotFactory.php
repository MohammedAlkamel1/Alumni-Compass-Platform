<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AnalyticsSnapshotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'metric_key' => $this->faker->randomElement(['daily_active_users', 'total_bookings', 'total_revenue', 'new_mentors']),
            'metric_value' => $this->faker->randomFloat(2, 0, 1000),
            'recorded_at' => $this->faker->dateTimeThisYear(),
        ];
    }
}
