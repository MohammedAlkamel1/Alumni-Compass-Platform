<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Auth\TokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuthMiddleware
{
    public function __construct(private readonly TokenService $tokenService) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $header = $request->header('Authorization', '');
        $token = str_starts_with($header, 'Bearer ') ? substr($header, 7) : null;

        $user = $this->tokenService->resolveUserFromToken($token);

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'errors' => [],
                'meta' => [],
            ], Response::HTTP_UNAUTHORIZED);
        }

        $request->setUserResolver(static fn () => $user);

        return $next($request);
    }
}
