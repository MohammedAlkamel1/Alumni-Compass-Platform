<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Messaging;

use App\Http\Requests\Api\ApiRequest;

class CreateConversationRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['nullable', 'string', 'in:direct'],
            'participant_user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }
}
