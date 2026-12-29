<?php

declare(strict_types=1);

namespace App\Services\AI;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class FastApiClient
{
    public function post(string $path, array $payload = [], $file = null): Response
    {
        $baseUrl = rtrim((string) config('services.fastapi.base_url'), '/');
        $timeout = (int) config('services.fastapi.timeout_seconds', 120);
        $retries = (int) config('services.fastapi.retries', 1);

        $apiKey  = (string) (config('services.fastapi.api_key') ?? '');
        $headers = $apiKey !== '' ? ['Authorization' => "Bearer {$apiKey}"] : [];

        try {
            $request = Http::withHeaders($headers)
                ->acceptJson()
                ->timeout($timeout)
                ->retry($retries, 300);

            if ($file) {
                // Multipart: attach file and all payload fields as form fields
                $http = $request;
                foreach ($payload as $key => $value) {
                    if (is_array($value)) {
                        $value = json_encode($value);
                    }
                    $http = $http->attach($key, (string) $value);
                }
                return $http
                    ->attach('file', file_get_contents($file->path()), $file->getClientOriginalName())
                    ->post("{$baseUrl}/" . ltrim($path, '/'))
                    ->throw();
            }

            return $request
                ->asJson()
                ->post("{$baseUrl}/" . ltrim($path, '/'), $payload)
                ->throw();
        } catch (ConnectionException | RequestException $e) {
            throw $e;
        }
    }
}
