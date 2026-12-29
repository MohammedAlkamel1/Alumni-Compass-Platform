<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AdminAuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'action' => $this->faker->randomElement(['user_login', 'user_updated', 'mentor_approved', 'settings_changed']),
            'ip_address' => $this->faker->ipv4(),
            'user_agent' => $this->faker->userAgent(),
            'metadata' => json_encode(['details' => 'test']),
        ];
    }
}
