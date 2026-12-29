<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MentorProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'years_experience',
        'hourly_rate_cents',
        'currency',
        'max_mentees',
        'accepting_new_mentees',
        'approval_status',
        'approved_at',
        'rating',
        'industry',
        'specializations',
        'certificates',
        'session_types',
        'meeting_duration',
        'mentoring_topics',
        'preferred_communication',
    ];

    protected function casts(): array
    {
        return [
            'years_experience' => 'integer',
            'hourly_rate_cents' => 'integer',
            'max_mentees' => 'integer',
            'accepting_new_mentees' => 'boolean',
            'approved_at' => 'datetime',
            'rating' => 'float',
            'specializations' => 'array',
            'certificates' => 'array',
            'session_types' => 'array',
            'meeting_duration' => 'integer',
            'mentoring_topics' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
