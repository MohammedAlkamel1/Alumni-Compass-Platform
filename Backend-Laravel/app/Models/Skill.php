<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Skill extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function mentors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'mentor_skill', 'skill_id', 'mentor_user_id')
            ->withPivot('proficiency')
            ->withTimestamps();
    }
}
