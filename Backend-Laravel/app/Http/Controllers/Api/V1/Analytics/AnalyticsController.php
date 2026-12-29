<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Analytics;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Booking;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AnalyticsController extends BaseApiController
{
    public function kpis(): JsonResponse
    {
        $totalUsers = User::query()->count();
        $totalMentors = User::query()->whereHas('roles', fn ($q) => $q->where('slug', 'mentor'))->count();
        $totalBookings = Booking::query()->count();
        $confirmedBookings = Booking::query()->where('status', 'confirmed')->count();
        $messages = Message::query()->count();

        return $this->success(data: [
            // legacy keys
            'users_total' => $totalUsers,
            'mentors_total' => $totalMentors,
            'bookings_total' => $totalBookings,
            'bookings_confirmed' => $confirmedBookings,
            'messages_total' => $messages,
            // keys expected by AdminDashboardPage
            'total_users' => $totalUsers,
            'total_mentors' => $totalMentors,
            'total_bookings' => $totalBookings,
            'revenue' => 0,
        ]);
    }

    public function snapshots(Request $request): JsonResponse
    {
        $days = min(max((int) $request->query('days', 7), 1), 90);

        // Build a day-by-day series for the dashboard chart
        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $result[] = [
                'date' => $date,
                'metrics' => [
                    'users' => User::query()->whereDate('created_at', '<=', $date)->count(),
                    'sessions' => Booking::query()->whereDate('created_at', '<=', $date)->count(),
                ],
            ];
        }

        return $this->success(data: $result);
    }
}
