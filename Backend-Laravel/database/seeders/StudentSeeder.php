<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        // Student-specific skills are handled in ProfileSeeder and AI request/analytics generation.
        Role::where('slug', 'student')->first()->users->each(function ($student) {
            // No explicit pivot table needed for student skills in this schema.
        });
    }
}
