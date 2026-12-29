<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MentorProfile;
use App\Models\Role;
use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class MentorSeeder extends Seeder
{
    public function run(): void
    {
        $mentorRole = Role::where('slug', 'mentor')->first();
        $mentors = $mentorRole->users;
        $skills = Skill::all()->keyBy('slug');

        $industries = [
            'Laravel Development',
            'Artificial Intelligence',
            'Cyber Security',
            'UI/UX Design',
            'Cloud Computing & DevOps',
            'Web Development',
            'FastAPI & APIs',
            'Data Science',
            'Mobile Development',
            'Software Architecture'
        ];

        $specializations = [
            ['Backend Development', 'API Design', 'System Architecture'],
            ['Machine Learning', 'Deep Learning', 'Data Science'],
            ['Penetration Testing', 'Network Security', 'Security Audits'],
            ['User Interface', 'User Experience', 'Prototyping'],
            ['AWS', 'Docker', 'Kubernetes', 'CI/CD'],
            ['Fullstack Web Development', 'Performance Tuning'],
            ['Microservices', 'FastAPI', 'FastAPI Webhooks'],
            ['Big Data', 'Data Visualizations', 'Python Dev'],
            ['iOS/Android Apps', 'React Native Development'],
            ['Enterprise Software Design', 'Legacy Refactoring'],
        ];

        $certificates = [
            ['Certified Laravel Developer', 'AWS Solution Architect'],
            ['Google TensorFlow Developer', 'Stanford AI Certificate'],
            ['Certified Ethical Hacker (CEH)', 'CISSP'],
            ['Nielsen Norman Group UX Master', 'Figma Certified Creator'],
            ['Docker Certified Associate', 'CKA'],
            ['Zend Certified PHP Engineer'],
            ['FastAPI Expert certification', 'Python Advanced Specialist'],
            ['Microsoft Certified Data Analyst', 'AWS Data Analytics'],
            ['Google Mobile Developer Certified'],
            ['TOGAF Certified Architect', 'Scrum Master'],
        ];

        $mentorSkills = [
            ['skill' => 'artificial-intelligence', 'proficiency' => 95],
            ['skill' => 'machine-learning', 'proficiency' => 90],
            ['skill' => 'data-science', 'proficiency' => 85],
            ['skill' => 'python', 'proficiency' => 88],
            ['skill' => 'laravel', 'proficiency' => 95],
            ['skill' => 'react', 'proficiency' => 90],
            ['skill' => 'web-development', 'proficiency' => 92],
            ['skill' => 'networking', 'proficiency' => 87],
            ['skill' => 'cyber-security', 'proficiency' => 91],
            ['skill' => 'cloud-computing', 'proficiency' => 88],
        ];

        foreach ($mentors as $index => $mentor) {
            $industry = $industries[$index % count($industries)];
            $specs = $specializations[$index % count($specializations)];
            $certs = $certificates[$index % count($certificates)];
            $approvedAt = Carbon::now()->subDays(180 - ($index * 11))->subHours(rand(1, 23));

            MentorProfile::updateOrCreate(
                ['user_id' => $mentor->id],
                [
                    'years_experience' => 5 + ($index % 8),
                    'hourly_rate_cents' => 3000 + ($index * 300), // $30 to $75
                    'currency' => 'USD',
                    'max_mentees' => 5,
                    'accepting_new_mentees' => true,
                    'approval_status' => 'approved',
                    'approved_at' => $approvedAt,
                    'rating' => 4.2 + (($index % 5) * 0.18), // 4.2 to 4.92
                    'industry' => $industry,
                    'specializations' => $specs,
                    'certificates' => $certs,
                    'session_types' => ['1-on-1 Mentorship', 'Career Guidance', 'Mock Interviews'],
                    'meeting_duration' => 60,
                    'mentoring_topics' => ["Career growth in {$industry}", "Mastering {$specs[0]}", "Technical guidance & review"],
                    'preferred_communication' => 'Zoom',
                    'created_at' => $mentor->created_at,
                    'updated_at' => $approvedAt,
                ]
            );

            // Sync skills
            $recommendedSkills = $this->skillsForMentor($index, $mentorSkills, $skills);
            $mentor->skills()->sync($recommendedSkills);
        }
    }

    private function skillsForMentor(int $index, array $mentorSkills, $skills): array
    {
        $skillSet = [];

        if ($index % 4 === 0) {
            $skillSet = ['artificial-intelligence', 'machine-learning', 'data-science', 'python'];
        } elseif ($index % 4 === 1) {
            $skillSet = ['laravel', 'react', 'web-development', 'cloud-computing'];
        } elseif ($index % 4 === 2) {
            $skillSet = ['networking', 'cloud-computing', 'python', 'cyber-security'];
        } else {
            $skillSet = ['cyber-security', 'networking', 'cloud-computing', 'laravel'];
        }

        $syncData = [];
        foreach ($mentorSkills as $skillInfo) {
            if (in_array($skillInfo['skill'], $skillSet, true) && isset($skills[$skillInfo['skill']])) {
                $syncData[$skills[$skillInfo['skill']]->id] = ['proficiency' => $skillInfo['proficiency']];
            }
        }

        return $syncData;
    }
}
