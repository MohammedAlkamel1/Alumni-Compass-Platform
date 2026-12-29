<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Profile;

use App\Http\Requests\Api\ApiRequest;

class UpsertProfileRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isStudent = $this->user()?->roles()->where('slug', 'student')->exists();
        $req = $isStudent ? 'required' : 'nullable';

        return [
            'name' => ['nullable', 'string', 'max:255'],
            'headline' => ['nullable', 'string', 'max:150'],
            'bio' => [$req, 'string'],
            'university' => [$req, 'string', 'max:150'],
            'graduation_year' => [$req, 'integer', 'min:1950', 'max:2100'],
            'current_company' => ['nullable', 'string', 'max:150'],
            'current_role' => ['nullable', 'string', 'max:150'],
            'country' => [$req, 'string', 'max:100'],
            'city' => [$req, 'string', 'max:100'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'avatar_url' => ['nullable', 'url', 'max:2048'],
            'linkedin_url' => ['nullable', 'url', 'max:2048'],
            'github_url' => ['nullable', 'url', 'max:2048'],
            'website_url' => ['nullable', 'url', 'max:2048'],
            'is_public' => ['nullable', 'boolean'],
            'faculty' => [$req, 'string', 'max:150'],
            'department' => [$req, 'string', 'max:150'],
            'career_goal' => [$req, 'string'],
            'target_job' => [$req, 'string', 'max:150'],
            'skills' => [$req, 'array', 'min:1'],
            'skills.*' => ['string'],
            'languages' => [$req, 'string', 'max:255'],
            'preferred_meeting_type' => [$req, 'string', 'max:50'],
        ];
    }
}
