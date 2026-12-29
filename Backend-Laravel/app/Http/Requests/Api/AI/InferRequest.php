<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\AI;

use App\Http\Requests\Api\ApiRequest;

class InferRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'operation' => ['required', 'string', 'in:recommend,cv/analyze,cv/optimize'],
            'payload' => ['nullable'],
            'file' => ['nullable', 'file', 'max:10240'],
        ];
    }

}
