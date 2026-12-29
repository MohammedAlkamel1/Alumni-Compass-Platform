<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Auth;

use App\Http\Requests\Api\ApiRequest;

class IssueOtpRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'purpose' => ['required', 'string', 'in:login,verify_email,password_reset'],
            'channel' => ['nullable', 'string', 'in:email,sms'],
        ];
    }
}
