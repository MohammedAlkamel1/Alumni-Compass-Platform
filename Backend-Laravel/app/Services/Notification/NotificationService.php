<?php

declare(strict_types=1);

namespace App\Services\Notification;

use App\Models\UserNotification;

class NotificationService
{
    /**
     * Create a persisted in-app notification for a user.
     *
     * @param  array<string,mixed>|null  $data  Extra JSON payload stored alongside the record.
     */
    public function create(
        int $userId,
        string $type,
        string $title,
        string $body,
        ?array $data = null
    ): UserNotification {
        return UserNotification::query()->create([
            'user_id' => $userId,
            'type'    => $type,
            'channel' => 'in_app',
            'title'   => $title,
            'body'    => $body,
            'data'    => $data,
            'is_read' => false,
            'sent_at' => now(),
        ]);
    }
}
