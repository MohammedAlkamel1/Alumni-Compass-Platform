<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class BookingFactory extends Factory
{
    public function definition(): array
    {
        $starts = $this->faker->dateTimeBetween('-1 month', '+1 month');
        $ends = (clone $starts)->modify('+1 hour');
        $statuses = ['pending', 'confirmed', 'completed', 'cancelled', 'rescheduled', 'rejected'];
        $status = $this->faker->randomElement($statuses);

        return [
            'starts_at' => $starts,
            'ends_at' => $ends,
            'status' => $status,
            'meeting_provider' => 'google_meet',
            'meeting_link' => 'https://meet.google.com/abc-defg-hij',
            'agenda' => $this->faker->paragraph(),
            'mentor_notes' => $this->faker->paragraph(),
            'price_cents' => $this->faker->numberBetween(2000, 10000),
            'currency' => 'USD',
            'confirmed_at' => in_array($status, ['confirmed', 'completed']) ? $starts : null,
            'completed_at' => $status === 'completed' ? $ends : null,
            'cancelled_at' => in_array($status, ['cancelled', 'rejected']) ? $starts : null,
        ];
    }
}
