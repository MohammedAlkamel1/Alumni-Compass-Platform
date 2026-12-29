<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Models\AiRequest;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;

class AiGatewayService
{
    public function __construct(
        private readonly FastApiClient $client,
        private readonly NotificationService $notifications
    ) {}

    /**
     * Route an AI operation to FastAPI.
     *
     * Operations that start with "cv/" are file-based and map to:
     *   cv/analyze  → POST /v1/cv/analyze  (multipart: file + target_role)
     *   cv/optimize → POST /v1/cv/optimize (multipart: file + target_role)
     */
    public function infer(?User $user, string $operation, array $payload, $file = null): array
    {
        $record = AiRequest::query()->create([
            'user_id'         => $user?->id,
            'provider'        => 'fastapi',
            'operation'       => $operation,
            'status'          => 'queued',
            'request_payload' => $payload,
        ]);

        $start = microtime(true);

        try {
            // Build the FastAPI path from the operation string
            // "cv/analyze" → "/v1/cv/analyze"
            // "recommend"  → "/v1/recommend"
            $path = str_starts_with($operation, 'cv/')
                ? "/v1/{$operation}"
                : "/v1/{$operation}";

            // For CV operations forward target_role as a form field
            $forwardPayload = [];
            if (str_starts_with($operation, 'cv/') && isset($payload['target_role'])) {
                $forwardPayload['target_role'] = $payload['target_role'];
            } elseif (!str_starts_with($operation, 'cv/')) {
                $forwardPayload = $payload;
            }

            $response  = $this->client->post($path, $forwardPayload, $file);
            $latencyMs = (int) round((microtime(true) - $start) * 1000);
            $json      = $response->json();

            $record->forceFill([
                'status'           => 'succeeded',
                'response_payload' => is_array($json) ? $json : ['raw' => $json],
                'latency_ms'       => $latencyMs,
                'processed_at'     => now(),
            ])->save();

            if ($user) {
                $this->notifyUserOnCompletion($user, $operation);
            }

            return [
                'provider'   => 'fastapi',
                'operation'  => $operation,
                'result'     => $record->response_payload,
                'latency_ms' => $latencyMs,
            ];
        } catch (RequestException $e) {
            $latencyMs    = (int) round((microtime(true) - $start) * 1000);
            $errorMessage = $this->safeErrorMessage($e);

            $record->forceFill([
                'status'        => 'failed',
                'error_message' => $errorMessage,
                'latency_ms'    => $latencyMs,
                'processed_at'  => now(),
            ])->save();

            throw $e;
        }
    }

    private function notifyUserOnCompletion(User $user, string $operation): void
    {
        match (true) {
            str_starts_with($operation, 'cv/') => $this->notifications->create(
                userId: $user->id,
                type:   'cv',
                title:  'CV Analysis Complete',
                body:   'Your CV has been analyzed. View your ATS score, keywords, and AI improvements.',
                data:   ['url' => '/cv']
            ),
            $operation === 'recommend' => $this->notifications->create(
                userId: $user->id,
                type:   'recommendation',
                title:  'Mentor Recommendations Ready',
                body:   'Your personalized mentor recommendations are ready to view.',
                data:   ['url' => '/recommendations']
            ),
            default => null,
        };
    }

    private function safeErrorMessage(RequestException $e): string
    {
        $message  = $e->getMessage();
        $response = $e->response;

        if ($response) {
            $body = $response->json();
            if (is_array($body)) {
                $detail = Arr::get($body, 'detail');
                if (is_string($detail) && $detail !== '') {
                    $message = $detail;
                }
            }
        }

        return $message;
    }
}
