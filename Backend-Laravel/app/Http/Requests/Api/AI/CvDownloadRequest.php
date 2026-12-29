<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\AI;

use Illuminate\Foundation\Http\FormRequest;

class CvDownloadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'improved_structured'                => ['required', 'array'],
            'improved_structured.summary'        => ['nullable', 'string'],
            'improved_structured.skills'         => ['nullable', 'array'],
            'improved_structured.experience'     => ['nullable', 'array'],
            'improved_structured.education'      => ['nullable', 'array'],
            'improved_structured.projects'       => ['nullable', 'array'],
            'template'                           => ['nullable', 'string', 'in:modern,minimal,executive'],
            'target_role'                        => ['nullable', 'string', 'max:100'],
        ];
    }
}
