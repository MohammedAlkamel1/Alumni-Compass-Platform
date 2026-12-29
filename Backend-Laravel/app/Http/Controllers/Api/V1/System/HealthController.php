<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\System;

use App\Http\Controllers\Api\BaseApiController;
use Illuminate\Http\JsonResponse;

final class HealthController extends BaseApiController
{
    public function __invoke(): JsonResponse
    {
        return $this->success(
            data: [
                'service' => config('app.name'),
                'environment' => app()->environment(),
                'timezone' => config('app.timezone'),
            ],
            message: 'Backend service is healthy.'
        );
    }
}
