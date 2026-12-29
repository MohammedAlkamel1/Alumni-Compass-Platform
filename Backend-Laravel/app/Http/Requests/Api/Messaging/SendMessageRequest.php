<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Messaging;

use App\Http\Requests\Api\ApiRequest;

class SendMessageRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:6000'],
            'message_type' => ['nullable', 'string', 'in:text'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
