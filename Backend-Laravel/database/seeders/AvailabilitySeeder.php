<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MentorAvailability;
use App\Models\Role;
use Illuminate\Database\Seeder;

class AvailabilitySeeder extends Seeder
{
    public function run(): void
    {
        $mentors = Role::where('slug', 'mentor')->first()->users;

        foreach ($mentors as $index => $mentor) {
            $timezone = 'Asia/Aden';
            
            $daysPattern = [
                [1, 3],       // Mon, Wed
                [2, 4],       // Tue, Thu
                [7, 2, 4],    // Sun, Tue, Thu
                [1, 2, 3],    // Mon, Tue, Wed
                [3, 4, 7],    // Wed, Thu, Sun
            ];
            
            $days = $daysPattern[$index % count($daysPattern)];

            foreach ($days as $dIndex => $day) {
                $start1 = (($index + $dIndex) % 2 === 0) ? '09:00:00' : '10:00:00';
                $end1 = (($index + $dIndex) % 2 === 0) ? '12:00:00' : '13:00:00';
                
                $start2 = (($index + $dIndex) % 2 === 0) ? '14:00:00' : '15:00:00';
                $end2 = (($index + $dIndex) % 2 === 0) ? '17:00:00' : '18:00:00';

                MentorAvailability::create([
                    'mentor_user_id' => $mentor->id,
                    'day_of_week' => $day,
                    'start_time' => $start1,
                    'end_time' => $end1,
                    'timezone' => $timezone,
                    'is_active' => true,
                ]);

                MentorAvailability::create([
                    'mentor_user_id' => $mentor->id,
                    'day_of_week' => $day,
                    'start_time' => $start2,
                    'end_time' => $end2,
                    'timezone' => $timezone,
                    'is_active' => true,
                ]);
            }
        }
    }
}
