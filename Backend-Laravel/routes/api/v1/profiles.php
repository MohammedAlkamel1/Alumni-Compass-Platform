<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Profile\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('profiles')->name('profiles.')->group(function (): void {
    Route::middleware('auth.api')->group(function (): void {
        Route::get('/me', [ProfileController::class, 'me'])->name('me');
        Route::get('/me/completion', [ProfileController::class, 'completion'])->name('completion');
        Route::put('/me', [ProfileController::class, 'upsertProfile'])->name('upsert');
        Route::put('/me/mentor', [ProfileController::class, 'upsertMentorProfile'])->name('mentor.upsert');
        Route::post('/me/avatar', [ProfileController::class, 'uploadAvatar'])->name('avatar.upload');
        Route::post('/me/delete', [ProfileController::class, 'deleteAccount'])->name('delete');
    });

    Route::get('/{user}', [ProfileController::class, 'showPublic'])
        ->whereNumber('user')
        ->name('show');
});
