<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        $skills = [
            ['name' => 'Artificial Intelligence', 'slug' => 'artificial-intelligence'],
            ['name' => 'Machine Learning', 'slug' => 'machine-learning'],
            ['name' => 'Data Science', 'slug' => 'data-science'],
            ['name' => 'Python', 'slug' => 'python'],
            ['name' => 'Laravel', 'slug' => 'laravel'],
            ['name' => 'React', 'slug' => 'react'],
            ['name' => 'Web Development', 'slug' => 'web-development'],
            ['name' => 'Networking', 'slug' => 'networking'],
            ['name' => 'Cyber Security', 'slug' => 'cyber-security'],
            ['name' => 'Cloud Computing', 'slug' => 'cloud-computing'],
        ];

        foreach ($skills as $skill) {
            Skill::updateOrCreate(['slug' => $skill['slug']], $skill);
        }
    }
}
