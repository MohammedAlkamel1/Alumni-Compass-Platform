<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\MentorDiscovery\MentorAvailabilityController;
use App\Http\Controllers\Api\V1\MentorDiscovery\MentorDiscoveryController;
use Illuminate\Support\Facades\Route;

Route::prefix('mentors')->name('mentors.')->group(function (): void {
    Route::get('/', [MentorDiscoveryController::class, 'index'])->name('index');
    Route::get('/{user}', [MentorDiscoveryController::class, 'show'])
        ->whereNumber('user')
        ->name('show');

    // Public: active slots for a mentor (for booking)
    Route::get('/{user}/availability', [MentorAvailabilityController::class, 'index'])
        ->whereNumber('user')
        ->name('availability.index');

    Route::middleware('auth.api')->group(function (): void {
        // Mentor's own full availability (including disabled slots)
        Route::get('/me/availability', [MentorAvailabilityController::class, 'mine'])
            ->name('availability.mine');

        // Replace all availability slots
        Route::put('/me/availability', [MentorAvailabilityController::class, 'update'])
            ->name('availability.update');

        // Delete a slot
        Route::delete('/me/availability/{slotId}', [MentorAvailabilityController::class, 'destroy'])
            ->whereNumber('slotId')
            ->name('availability.destroy');

        // Toggle enable/disable a slot
        Route::patch('/me/availability/{slotId}/toggle', [MentorAvailabilityController::class, 'toggle'])
            ->whereNumber('slotId')
            ->name('availability.toggle');

        // Mentor's own bookings for availability dashboard
        Route::get('/me/bookings', [MentorAvailabilityController::class, 'myBookings'])
            ->name('availability.bookings');

        Route::get('/me/students', [MentorDiscoveryController::class, 'students'])
            ->middleware('role:mentor')
            ->name('students');
    });
});
