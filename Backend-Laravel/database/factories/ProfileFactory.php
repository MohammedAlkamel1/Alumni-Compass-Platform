<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProfileFactory extends Factory
{
    public function definition(): array
    {
        $cities = ['Sana\'a', 'Taiz', 'Aden', 'Ibb', 'Dhamar', 'Hadramout', 'Al Hudaydah', 'Mukalla'];
        $universities = ['Taiz University', 'Sana\'a University', 'Aden University', 'Hadhramout University', 'Thamar University'];

        return [
            'headline' => $this->faker->jobTitle(),
            'bio' => $this->faker->paragraph(),
            'university' => $this->faker->randomElement($universities),
            'graduation_year' => $this->faker->numberBetween(2022, 2026),
            'current_company' => $this->faker->company(),
            'current_role' => $this->faker->jobTitle(),
            'country' => 'Yemen',
            'city' => $this->faker->randomElement($cities),
            'timezone' => 'Asia/Aden',
            'avatar_url' => 'https://ui-avatars.com/api/?name='.urlencode($this->faker->name()),
            'linkedin_url' => 'https://linkedin.com/in/'.$this->faker->slug(),
            'github_url' => 'https://github.com/'.$this->faker->slug(),
            'website_url' => $this->faker->url(),
            'is_public' => true,
            'completion_score' => $this->faker->numberBetween(50, 100),
        ];
    }
}
