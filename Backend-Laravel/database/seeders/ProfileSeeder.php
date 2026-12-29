<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProfileSeeder extends Seeder
{
    public function run(): void
    {
        $admins = Role::where('slug', 'admin')->first()->users;
        $students = Role::where('slug', 'student')->first()->users;
        $mentors = Role::where('slug', 'mentor')->first()->users;

        $universities = [
            'University of Science and Technology',
            'Sana\'a University',
            'University of Taiz',
            'Aden University',
            'Ibb University',
            'Hadhramout University',
            'Al-Razi University'
        ];

        $cities = ['Taiz', 'Sana\'a', 'Aden', 'Ibb', 'Mukalla', 'Hodeidah', 'Dhamar'];

        $studentFocus = [
            'Laravel Developer',
            'React Frontend Developer',
            'Fullstack Web Developer',
            'AI Engineer',
            'Data Scientist',
            'Machine Learning Specialist',
            'Cyber Security Analyst',
            'UI/UX Designer',
            'Node.js Developer',
            'FastAPI Developer'
        ];

        $skillsList = [
            ['Laravel', 'PHP', 'MySQL', 'Git', 'Bootstrap'],
            ['React', 'JavaScript', 'TailwindCSS', 'Redux', 'Git'],
            ['Next.js', 'React', 'TypeScript', 'Node.js', 'PostgreSQL'],
            ['Python', 'FastAPI', 'PyTorch', 'SQL', 'Docker'],
            ['Python', 'TensorFlow', 'Scikit-Learn', 'Pandas', 'Machine Learning'],
            ['Cyber Security', 'Network Security', 'Linux', 'Ethical Hacking', 'Wireshark'],
            ['Figma', 'UI/UX', 'Wireframing', 'Prototyping', 'User Research'],
            ['Node.js', 'Express', 'MongoDB', 'Redis', 'REST APIs'],
            ['React Native', 'Mobile Apps', 'JavaScript', 'Firebase', 'Git'],
            ['Data Science', 'Data Analysis', 'SQL', 'Tableau', 'Python'],
        ];

        // Seed Admin Profiles
        foreach ($admins as $index => $admin) {
            Profile::updateOrCreate(
                ['user_id' => $admin->id],
                [
                    'headline' => 'System Administrator & Coordinator',
                    'bio' => 'Responsible for oversight, user verification, and platform integrity on Alumni Compass.',
                    'university' => 'University of Science and Technology',
                    'graduation_year' => 2018,
                    'current_company' => 'Alumni Compass Org',
                    'current_role' => 'Administrator',
                    'country' => 'Yemen',
                    'city' => 'Sana\'a',
                    'timezone' => 'Asia/Aden',
                    'avatar_url' => 'https://api.dicebear.com/7.x/adventurer/svg?seed=' . urlencode($admin->name),
                    'linkedin_url' => 'https://linkedin.com/in/' . strtolower(str_replace([' ', '.'], ['-2', ''], $admin->name)),
                    'github_url' => 'https://github.com/' . strtolower(str_replace([' ', '.'], ['-2', ''], $admin->name)),
                    'website_url' => 'https://alumnicompass.test',
                    'faculty' => 'Faculty of Computing',
                    'department' => 'Software Engineering',
                    'career_goal' => 'Maintain the ultimate platform linking graduates with leading mentors in Yemen.',
                    'target_job' => 'Platform Lead',
                    'skills' => ['Laravel', 'PostgreSQL', 'Project Management', 'Linux Admin'],
                    'languages' => 'Arabic, English',
                    'preferred_meeting_type' => 'Online',
                    'is_public' => true,
                    'completion_score' => 100,
                    'cv_filename' => null,
                ]
            );
        }

        // Seed Student Profiles
        foreach ($students as $index => $student) {
            $focus = $studentFocus[$index % count($studentFocus)];
            $skills = $skillsList[$index % count($skillsList)];
            $university = $universities[$index % count($universities)];
            $city = $cities[$index % count($cities)];
            $cleanName = strtolower(str_replace([' ', '.', 'Eng', 'Dr'], ['-', '', '', ''], $student->name));

            Profile::updateOrCreate(
                ['user_id' => $student->id],
                [
                    'headline' => "Aspiring {$focus} | Graduate",
                    'bio' => "Motivated graduate from {$university} with deep interest in {$focus}. Eager to grow professionally under seasoned mentorship.",
                    'university' => $university,
                    'graduation_year' => 2025 - ($index % 2), // 2024 or 2025
                    'current_company' => null,
                    'current_role' => 'Graduate Student',
                    'country' => 'Yemen',
                    'city' => $city,
                    'timezone' => 'Asia/Aden',
                    'avatar_url' => 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . urlencode($student->name),
                    'linkedin_url' => "https://linkedin.com/in/{$cleanName}",
                    'github_url' => "https://github.com/{$cleanName}",
                    'website_url' => "https://{$cleanName}.dev",
                    'faculty' => 'Faculty of Engineering & Computer Science',
                    'department' => 'Computer Science & IT',
                    'career_goal' => "To secure a position as a junior {$focus} and master modern software engineering practices.",
                    'target_job' => $focus,
                    'skills' => $skills,
                    'languages' => 'Arabic, English',
                    'preferred_meeting_type' => 'Online',
                    'is_public' => true,
                    'completion_score' => 100,
                    'cv_filename' => "cv_{$cleanName}.pdf",
                    'created_at' => $student->created_at,
                    'updated_at' => $student->created_at,
                ]
            );
        }

        // Seed Mentor Profiles
        $mentorFocus = [
            'Senior Laravel Architect',
            'AI / ML Lead Consultant',
            'Cyber Security Expert',
            'UI/UX Design Director',
            'Cloud Solutions Specialist',
            'Fullstack Engineering Lead',
            'FastAPI & Backend Architect',
            'Data Science Consultant',
            'Mobile Dev Specialist',
            'DevOps Lead Engineer'
        ];

        $mentorCompanies = [
            'Yemen Mobile',
            'TeleYemen',
            'Sabafon',
            'Al-Kuraimi Bank',
            'Tadhamon Bank',
            'University of Science and Technology',
            'Sana\'a University',
            'Spatium Yemen',
            'Y-Telecom',
            'Hadhramout Tech'
        ];

        foreach ($mentors as $index => $mentor) {
            $focus = $mentorFocus[$index % count($mentorFocus)];
            $skills = $skillsList[($index + 3) % count($skillsList)];
            $university = $universities[($index + 2) % count($universities)];
            $city = $cities[($index + 1) % count($cities)];
            $company = $mentorCompanies[$index % count($mentorCompanies)];
            $cleanName = strtolower(str_replace([' ', '.', 'Eng', 'Dr'], ['-2', '', '', ''], $mentor->name));

            Profile::updateOrCreate(
                ['user_id' => $mentor->id],
                [
                    'headline' => "{$focus} at {$company}",
                    'bio' => "Seasoned professional with over 8 years of experience. Providing guidance on System Design, {$focus}, and career strategy in the Yemeni market.",
                    'university' => $university,
                    'graduation_year' => 2012 + ($index % 5),
                    'current_company' => $company,
                    'current_role' => $focus,
                    'country' => 'Yemen',
                    'city' => $city,
                    'timezone' => 'Asia/Aden',
                    'avatar_url' => 'https://api.dicebear.com/7.x/bottts/svg?seed=' . urlencode($mentor->name),
                    'linkedin_url' => "https://linkedin.com/in/{$cleanName}",
                    'github_url' => "https://github.com/{$cleanName}",
                    'website_url' => "https://{$cleanName}.info",
                    'faculty' => 'Faculty of Computing',
                    'department' => 'Software Engineering',
                    'career_goal' => 'Empower young local developers to build global-standard products.',
                    'target_job' => $focus,
                    'skills' => $skills,
                    'languages' => 'Arabic, English',
                    'preferred_meeting_type' => 'Online',
                    'is_public' => true,
                    'completion_score' => 100,
                    'cv_filename' => null,
                    'created_at' => $mentor->created_at,
                    'updated_at' => $mentor->created_at,
                ]
            );
        }
    }
}
