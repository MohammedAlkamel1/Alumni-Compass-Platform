<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('slug', 'admin')->first();
        $mentorRole = Role::where('slug', 'mentor')->first();
        $studentRole = Role::where('slug', 'student')->first();

        // 2 Admin Accounts
        $adminsData = [
            [
                'email' => 'admin@alumnicompass.test',
                'name' => 'Hisham Al-Yousofi',
            ],
            [
                'email' => 'admin2@alumnicompass.test',
                'name' => 'Amjad Al-Qirshi',
            ]
        ];

        foreach ($adminsData as $index => $data) {
            $createdAt = Carbon::now()->subDays(180 - ($index * 30))->subHours(rand(1, 23));
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => bcrypt('Password123!'),
                    'is_active' => true,
                    'email_verified_at' => $createdAt->copy()->addMinutes(15),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]
            );
            $user->roles()->sync([$adminRole->id]);
        }

        // 15 Mentor Accounts
        $mentorNames = [
            'Eng. Samir Al-Akwa',
            'Dr. Faisal Al-Hamdi',
            'Eng. Adel Al-Qadhi',
            'Dr. Nabil Al-Raee',
            'Eng. Mohammed Al-Mikhlafi',
            'Eng. Yasser Al-Shawafi',
            'Dr. Arwa Al-Sanaani',
            'Eng. Hanan Al-Ariqi',
            'Dr. Tariq Al-Sabri',
            'Eng. Waleed Al-Saeedi',
            'Dr. Reem Al-Kuhlani',
            'Eng. Mazen Al-Shiri',
            'Dr. Bushra Al-Haddad',
            'Eng. Khalid Al-Baadani',
            'Eng. Murad Al-Wasabi',
        ];

        foreach ($mentorNames as $index => $name) {
            $email = $index === 0 ? 'mentor@alumnicompass.test' : "mentor{$index}@alumnicompass.test";
            $createdAt = Carbon::now()->subDays(180 - ($index * 11))->subHours(rand(1, 23));
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => bcrypt('Password123!'),
                    'is_active' => true,
                    'email_verified_at' => $createdAt->copy()->addMinutes(30),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]
            );
            $user->roles()->sync([$mentorRole->id]);
        }

        // 15 Student Accounts
        $studentNames = [
            'Ahmed Al-Hakimi',
            'Mohammed Al-Ansi',
            'Abdulrahman Al-Mutawakel',
            'Ali Al-Sharabi',
            'Khaled Al-Qubati',
            'Omar Al-Haddad',
            'Fatima Al-Rimi',
            'Yasmin Al-Washali',
            'Osama Al-Kboodi',
            'Hamza Al-Humaimi',
            'Mustafa Al-Dhabhani',
            'Bilal Al-Ghazali',
            'Mona Al-Audaini',
            'Amani Al-Mulaiki',
            'Ibrahim Al-Mansoub',
        ];

        foreach ($studentNames as $index => $name) {
            $email = $index === 0 ? 'student@alumnicompass.test' : "student{$index}@alumnicompass.test";
            $createdAt = Carbon::now()->subDays(180 - ($index * 11) - 5)->subHours(rand(1, 23));
            $user = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => bcrypt('Password123!'),
                    'is_active' => true,
                    'email_verified_at' => $createdAt->copy()->addMinutes(45),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]
            );
            $user->roles()->sync([$studentRole->id]);
        }
    }
}

