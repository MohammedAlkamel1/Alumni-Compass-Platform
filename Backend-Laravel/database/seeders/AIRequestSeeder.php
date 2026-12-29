<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AiRequest;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class AIRequestSeeder extends Seeder
{
    public function run(): void
    {
        $students = Role::where('slug', 'student')->first()->users;
        $mentors = Role::where('slug', 'mentor')->first()->users;

        $skillsPool = ['Laravel', 'React', 'Next.js', 'FastAPI', 'Node.js', 'AI', 'Machine Learning', 'Cyber Security', 'UI/UX', 'Data Science'];

        foreach ($students as $sIndex => $student) {
            // Seed exactly 4 AI recommendation records per student (15 * 4 = 60 records)
            for ($r = 0; $r < 4; $r++) {
                $dayOffset = 180 - (($sIndex * 10 + $r * 35) % 180);
                $processedAt = Carbon::now()->subDays($dayOffset)->subMinutes(rand(1, 1000));
                
                $mentor1 = $mentors[($sIndex + $r) % $mentors->count()];
                $mentor2 = $mentors[($sIndex + $r + 1) % $mentors->count()];

                $targetJob = $student->profile->target_job ?? 'Software Developer';
                $studentSkills = $student->profile->skills ?? ['Laravel', 'React'];

                AiRequest::create([
                    'user_id' => $student->id,
                    'provider' => 'fastapi',
                    'operation' => 'recommend',
                    'status' => 'succeeded',
                    'request_payload' => [
                        'major' => $student->profile->department ?? 'Computer Science',
                        'target_role' => $targetJob,
                        'skills' => $studentSkills,
                        'experience_years' => 0.0,
                        'career_goal' => $student->profile->career_goal ?? 'Gain professional experience.',
                        'university' => $student->profile->university ?? 'University of Science and Technology',
                    ],
                    'response_payload' => [
                        'recommended_mentors' => [
                            [
                                'id' => $mentor1->id,
                                'name' => $mentor1->name,
                                'headline' => $mentor1->profile->headline ?? 'Senior Specialist',
                                'match_score' => 95 - ($r * 2),
                            ],
                            [
                                'id' => $mentor2->id,
                                'name' => $mentor2->name,
                                'headline' => $mentor2->profile->headline ?? 'Senior Specialist',
                                'match_score' => 88 - ($r * 3),
                            ]
                        ],
                        'skills_match' => [
                            'matched' => array_values(array_intersect($studentSkills, $skillsPool)),
                            'missing' => array_values(array_slice(array_diff($skillsPool, $studentSkills), 0, 3)),
                        ]
                    ],
                    'latency_ms' => rand(150, 450),
                    'processed_at' => $processedAt,
                    'created_at' => $processedAt,
                    'updated_at' => $processedAt,
                ]);
            }

            // Seed exactly 2 CV analysis records per student (15 * 2 = 30 records)
            for ($c = 0; $c < 2; $c++) {
                $dayOffset = 180 - (($sIndex * 10 + $c * 70 + 15) % 180);
                $processedAt = Carbon::now()->subDays($dayOffset)->subMinutes(rand(1, 1000));
                
                $atsScore = 65 + ($sIndex % 5) * 5 + ($c * 10); // score ranges from 65 to 95
                $grammarScore = 75 + ($sIndex % 4) * 5 + ($c * 5);
                $formattingScore = 70 + ($sIndex % 5) * 5 + ($c * 5);
                $keywordScore = 60 + ($sIndex % 6) * 5 + ($c * 8);
                $readabilityScore = 72 + ($sIndex % 4) * 6 + ($c * 5);

                $targetJob = $student->profile->target_job ?? 'Software Developer';
                $cleanName = strtolower(str_replace([' ', '.', 'Eng', 'Dr'], ['-', '', '', ''], $student->name));
                
                $missingSkills = array_values(array_slice(array_diff($skillsPool, $student->profile->skills ?? []), 0, 3));

                AiRequest::create([
                    'user_id' => $student->id,
                    'provider' => 'fastapi',
                    'operation' => 'cv/analyze',
                    'status' => 'succeeded',
                    'request_payload' => [
                        'cv_filename' => "cv_{$cleanName}.pdf",
                        'target_role' => $targetJob,
                    ],
                    'response_payload' => [
                        'ats_score' => $atsScore,
                        'grammar_score' => $grammarScore,
                        'formatting_score' => $formattingScore,
                        'keyword_score' => $keywordScore,
                        'readability_score' => $readabilityScore,
                        'overall_score' => (int) round(($atsScore + $grammarScore + $formattingScore + $keywordScore + $readabilityScore) / 5),
                        'skills' => $student->profile->skills ?? ['Laravel', 'React'],
                        'missing_skills' => $missingSkills,
                        'recommendations' => [
                            "Include more dynamic action verbs at the beginning of each bullet point under your projects.",
                            "Mention specific experience or course projects related to: " . implode(', ', $missingSkills) . ".",
                            "Verify that your layout uses standard margin sizes and standard ATS-friendly fonts like Arial or Calibri.",
                        ]
                    ],
                    'latency_ms' => rand(600, 1500),
                    'processed_at' => $processedAt,
                    'created_at' => $processedAt,
                    'updated_at' => $processedAt,
                ]);
            }
        }
    }
}
