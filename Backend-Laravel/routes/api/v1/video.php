<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Video\VideoController;
use Illuminate\Support\Facades\Route;

Route::prefix('video')->name('video.')->middleware('auth.api')->group(function (): void {
    Route::get('/history', [VideoController::class, 'history'])->name('history');
    Route::post('/session', [VideoController::class, 'createSession'])->name('session.create');
    Route::get('/session/{bookingId}', [VideoController::class, 'getSessionByBooking'])->name('session.show');
    Route::post('/session/{sessionId}/join', [VideoController::class, 'joinSession'])->name('session.join');
    Route::post('/session/{sessionId}/leave', [VideoController::class, 'leaveSession'])->name('session.leave');
    Route::post('/session/{sessionId}/end', [VideoController::class, 'endSession'])->name('session.end');
    Route::post('/complete', [VideoController::class, 'completeSession'])->name('complete');
    Route::post('/token', [VideoController::class, 'token'])->name('token');
    Route::post('/chat', [VideoController::class, 'sendChat'])->name('chat.send');
    Route::get('/chat/{sessionId}', [VideoController::class, 'getChatHistory'])->name('chat.history');
    Route::get('/session/{sessionId}/participants', [VideoController::class, 'getParticipants'])->name('session.participants');
    Route::get('/session/{sessionId}/statistics', [VideoController::class, 'getStatistics'])->name('session.statistics');
    Route::post('/signal', [VideoController::class, 'signal'])->name('signal');
    Route::get('/signal/{sessionId}/poll', [VideoController::class, 'pollSignals'])->name('signal.poll');
});
