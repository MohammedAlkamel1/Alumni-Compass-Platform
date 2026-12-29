<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Booking\BookingController;
use Illuminate\Support\Facades\Route;

Route::prefix('bookings')->name('bookings.')->group(function (): void {
    Route::get('/mentors/{user}/slots', [BookingController::class, 'slots'])
        ->whereNumber('user')
        ->name('slots');

    Route::middleware('auth.api')->group(function (): void {
        Route::get('/', [BookingController::class, 'index'])->name('index');
        Route::get('/{booking}', [BookingController::class, 'show'])
            ->whereNumber('booking')
            ->name('show');
        Route::post('/', [BookingController::class, 'store'])->name('store');
        Route::post('/{booking}/confirm', [BookingController::class, 'confirm'])
            ->whereNumber('booking')
            ->name('confirm');
        Route::post('/{booking}/cancel', [BookingController::class, 'cancel'])
            ->whereNumber('booking')
            ->name('cancel');
        Route::post('/{booking}/reschedule', [BookingController::class, 'reschedule'])
            ->whereNumber('booking')
            ->name('reschedule');
    });
});
