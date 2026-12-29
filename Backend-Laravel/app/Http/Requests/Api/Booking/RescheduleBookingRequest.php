<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Booking;

use App\Http\Requests\Api\ApiRequest;

class RescheduleBookingRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'agenda' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
