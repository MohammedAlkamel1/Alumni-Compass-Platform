<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\MentorDiscovery;

use App\Http\Requests\Api\ApiRequest;

class MentorIndexRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'skills' => ['nullable', 'array'],
            'skills.*' => ['string', 'max:140'],
            'min_years_experience' => ['nullable', 'integer', 'min:0', 'max:80'],
            'max_hourly_rate_cents' => ['nullable', 'integer', 'min:0'],
            'accepting_new_mentees' => ['nullable', 'boolean'],
            'day_of_week' => ['nullable', 'integer', 'between:0,6'],
            'sort' => ['nullable', 'string', 'in:relevance,experience,price_low,price_high,recent'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
