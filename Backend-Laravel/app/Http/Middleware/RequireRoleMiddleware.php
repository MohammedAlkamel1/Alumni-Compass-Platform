<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): mixed
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'errors' => [],
                'meta' => [],
            ], Response::HTTP_UNAUTHORIZED);
        }

        $hasRole = $user->roles()->whereIn('slug', $roles)->exists();

        if (! $hasRole) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden.',
                'errors' => [],
                'meta' => [],
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
