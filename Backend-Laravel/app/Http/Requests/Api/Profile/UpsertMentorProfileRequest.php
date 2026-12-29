<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Profile;

use App\Http\Requests\Api\ApiRequest;

class UpsertMentorProfileRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
            'hourly_rate_cents' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'max_mentees' => ['nullable', 'integer', 'min:0', 'max:200'],
            'accepting_new_mentees' => ['nullable', 'boolean'],
            'industry' => ['nullable', 'string', 'max:150'],
            'specializations' => ['nullable', 'array'],
            'specializations.*' => ['string'],
            'certificates' => ['nullable', 'array'],
            'certificates.*' => ['string'],
            'session_types' => ['nullable', 'array'],
            'session_types.*' => ['string'],
            'meeting_duration' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'mentoring_topics' => ['nullable', 'array'],
            'mentoring_topics.*' => ['string'],
            'preferred_communication' => ['nullable', 'string', 'max:100'],
        ];
    }
}
