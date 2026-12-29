<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\System\HealthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/health', HealthController::class)->name('health');

        require __DIR__.'/api/v1/auth.php';
        require __DIR__.'/api/v1/profiles.php';
        require __DIR__.'/api/v1/mentor-discovery.php';
        require __DIR__.'/api/v1/bookings.php';
        require __DIR__.'/api/v1/messaging.php';
        require __DIR__.'/api/v1/admin.php';
        require __DIR__.'/api/v1/analytics.php';
        require __DIR__.'/api/v1/ai.php';
        require __DIR__.'/api/v1/video.php';

    });
});
