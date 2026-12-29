<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AdminBookingController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        $isExport = (bool) $request->query('export', false);
        $requestedPerPage = (int) $request->query('per_page', 20);
        $perPage = ($isExport || $requestedPerPage > 100) ? 9999 : min(max($requestedPerPage, 1), 100);

        $query = Booking::query()->with(['mentor:id,name,email', 'mentee:id,name,email']);

        // Status filter
        if ($status = trim((string) $request->query('status', ''))) {
            $query->where('status', $status);
        }

        // Search query (booking ID, agenda, mentor name/email, mentee name/email)
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search): void {
                if (is_numeric($search)) {
                    $q->where('id', (int) $search);
                }
                $q->orWhere('agenda', 'like', "%{$search}%")
                  ->orWhereHas('mentor', function ($mq) use ($search): void {
                      $mq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  })
                  ->orWhereHas('mentee', function ($sq) use ($search): void {
                      $sq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Specific Mentor Name filter
        if ($mentorName = trim((string) $request->query('mentor_name', ''))) {
            $query->whereHas('mentor', function ($mq) use ($mentorName): void {
                $mq->where('name', 'like', "%{$mentorName}%");
            });
        }

        // Specific Student/Mentee Name filter
        if ($studentName = trim((string) $request->query('student_name', ''))) {
            $query->whereHas('mentee', function ($sq) use ($studentName): void {
                $sq->where('name', 'like', "%{$studentName}%");
            });
        }

        // Date range filters
        if ($startDate = $request->query('start_date')) {
            $query->whereDate('starts_at', '>=', $startDate);
        }

        if ($endDate = $request->query('end_date')) {
            $query->whereDate('starts_at', '<=', $endDate);
        }

        $bookings = $query->orderByDesc('id')->paginate($perPage);

        $items = collect($bookings->items())->map(function (Booking $b): array {
            $startsAt = $b->starts_at;
            $endsAt = $b->ends_at;
            $duration = ($startsAt && $endsAt) ? $startsAt->diffInMinutes($endsAt) : 60;

            return [
                'id' => $b->id,
                'mentor_id' => $b->mentor_user_id,
                'student_id' => $b->mentee_user_id,
                'mentor' => $b->mentor ? [
                    'id' => $b->mentor->id,
                    'name' => $b->mentor->name,
                    'email' => $b->mentor->email,
                ] : null,
                'mentee' => $b->mentee ? [
                    'id' => $b->mentee->id,
                    'name' => $b->mentee->name,
                    'email' => $b->mentee->email,
                ] : null,
                'student' => $b->mentee ? [
                    'id' => $b->mentee->id,
                    'name' => $b->mentee->name,
                    'email' => $b->mentee->email,
                ] : null,
                'date' => $startsAt ? $startsAt->format('Y-m-d') : null,
                'start_time' => $startsAt ? $startsAt->format('H:i') : null,
                'end_time' => $endsAt ? $endsAt->format('H:i') : null,
                'duration_minutes' => $duration,
                'status' => strtolower((string) $b->status),
                'agenda' => $b->agenda,
                'meeting_link' => $b->meeting_link,
                'created_at' => $b->created_at,
            ];
        });

        return $this->success(
            data: $items,
            meta: [
                'pagination' => [
                    'current_page' => $bookings->currentPage(),
                    'per_page' => $bookings->perPage(),
                    'total' => $bookings->total(),
                    'last_page' => $bookings->lastPage(),
                ],
            ]
        );
    }
}
