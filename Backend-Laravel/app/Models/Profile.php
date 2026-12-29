<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'headline',
        'bio',
        'university',
        'graduation_year',
        'current_company',
        'current_role',
        'country',
        'city',
        'timezone',
        'avatar_url',
        'linkedin_url',
        'github_url',
        'website_url',
        'is_public',
        'completion_score',
        'cv_filename',
        'faculty',
        'department',
        'career_goal',
        'target_job',
        'skills',
        'languages',
        'preferred_meeting_type',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'completion_score' => 'integer',
            'graduation_year' => 'integer',
            'skills' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
