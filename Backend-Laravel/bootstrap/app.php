<?php

use App\Http\Middleware\ApiTokenAuthMiddleware;
use App\Http\Middleware\RequireRoleMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(SecurityHeadersMiddleware::class);

        $middleware->alias([
            'auth.api' => ApiTokenAuthMiddleware::class,
            'role' => RequireRoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (Throwable $exception, $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = $exception instanceof HttpExceptionInterface
                ? $exception->getStatusCode()
                : Response::HTTP_INTERNAL_SERVER_ERROR;

            $message = $status >= 500
                ? (config('app.debug') ? $exception->getMessage() : 'Internal server error.')
                : ($exception->getMessage() ?: 'Request failed.');

            return response()->json([
                'success' => false,
                'message' => $message,
                'errors' => [],
                'meta' => [],
            ], $status);
        });
    })
    ->booted(function () {
        RateLimiter::for('auth', function ($request) {
            $key = (string) ($request->ip().'|'.($request->input('email') ?? ''));

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('otp', function ($request) {
            $key = (string) ($request->ip().'|'.((int) optional($request->user())->id));

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('api', function ($request) {
            $key = (string) ($request->ip().'|'.((int) optional($request->user())->id));

            return Limit::perMinute(120)->by($key);
        });
    })
    ->create();
