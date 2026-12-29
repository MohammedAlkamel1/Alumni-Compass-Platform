<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Messaging\ConversationController;
use App\Http\Controllers\Api\V1\Messaging\MessageController;
use App\Http\Controllers\Api\V1\Messaging\NotificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('messages')->name('messages.')->group(function (): void {
    Route::middleware('auth.api')->group(function (): void {
        Route::get('/conversations', [ConversationController::class, 'index'])->name('conversations.index');
        Route::post('/conversations', [ConversationController::class, 'store'])->name('conversations.store');

        Route::get('/conversations/{conversation}/messages', [MessageController::class, 'index'])
            ->whereNumber('conversation')
            ->name('messages.index');
        Route::post('/conversations/{conversation}/messages', [MessageController::class, 'store'])
            ->whereNumber('conversation')
            ->name('messages.store');
        Route::post('/conversations/{conversation}/read', [MessageController::class, 'markRead'])
            ->whereNumber('conversation')
            ->name('conversations.read');

        // Notification endpoints
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
            ->whereNumber('notification')
            ->name('notifications.read');
        Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])
            ->whereNumber('notification')
            ->name('notifications.destroy');
    });
});
