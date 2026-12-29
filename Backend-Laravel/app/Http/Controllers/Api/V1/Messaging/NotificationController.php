<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Messaging;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class NotificationController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $filter = $request->query('filter', 'all');

        $query = UserNotification::query()
            ->where('user_id', $user->id)
            ->orderByDesc('created_at');

        if ($filter === 'unread') {
            $query->where('is_read', false);
        } elseif ($filter === 'read') {
            $query->where('is_read', true);
        }

        $notifications = $query->paginate((int) $request->query('per_page', 15));

        return $this->success(
            data: $notifications->items(),
            meta: [
                'pagination' => [
                    'current_page' => $notifications->currentPage(),
                    'per_page'     => $notifications->perPage(),
                    'total'        => $notifications->total(),
                    'last_page'    => $notifications->lastPage(),
                ],
            ]
        );
    }

    public function unreadCount(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $count = UserNotification::query()
            ->where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        return $this->success(data: ['unread_count' => $count]);
    }

    public function markRead(Request $request, UserNotification $notification): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ((int) $notification->user_id !== (int) $user->id) {
            return $this->error('Forbidden.', Response::HTTP_FORBIDDEN);
        }

        $notification->forceFill([
            'is_read' => true,
            'read_at' => now(),
        ])->save();

        return $this->success($notification->fresh(), 'Notification marked as read.');
    }

    public function markAllRead(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        UserNotification::query()
            ->where('user_id', $user->id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return $this->success(message: 'All notifications marked as read.');
    }

    public function destroy(Request $request, UserNotification $notification): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ((int) $notification->user_id !== (int) $user->id) {
            return $this->error('Forbidden.', Response::HTTP_FORBIDDEN);
        }

        $notification->delete();

        return $this->success(message: 'Notification deleted.');
    }
}
