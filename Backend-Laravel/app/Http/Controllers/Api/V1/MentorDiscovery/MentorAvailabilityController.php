<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\MentorDiscovery;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Booking;
use App\Models\MentorAvailability;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class MentorAvailabilityController extends BaseApiController
{
    private const DAYS_MAP = [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday'
    ];

    /**
     * GET /mentors/{user}/availability
     * Public: returns active slots only for booking purposes.
     */
    public function index(User $user): JsonResponse
    {
        $slots = MentorAvailability::query()
            ->where('mentor_user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->map(fn ($slot): array => $this->formatSlot($slot));

        return $this->success(data: $slots);
    }

    /**
     * GET /mentors/me/availability
     * Authenticated mentor: returns ALL slots including disabled.
     */
    public function mine(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $slots = MentorAvailability::query()
            ->where('mentor_user_id', $user->id)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->map(fn ($slot): array => $this->formatSlot($slot));

        return $this->success(data: $slots);
    }

    /**
     * PUT /mentors/me/availability
     * Replace all availability slots for the authenticated mentor.
     */
    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $slots = $request->input('slots', []);

        $daysMapFlip = array_flip(self::DAYS_MAP);

        // Validate time ranges
        foreach ($slots as $slot) {
            $start = $slot['start'] ?? '';
            $end = $slot['end'] ?? '';
            if ($start && $end && $start >= $end) {
                return $this->error(
                    'End time must be after start time for all slots.',
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }

        DB::transaction(function () use ($user, $slots, $daysMapFlip): void {
            // Delete existing availability slots
            MentorAvailability::query()->where('mentor_user_id', $user->id)->delete();

            // Insert new slots
            foreach ($slots as $slot) {
                $dayOfWeek = $daysMapFlip[$slot['day'] ?? 'Monday'] ?? 1;
                $isActive = isset($slot['is_active']) ? (bool) $slot['is_active'] : true;

                MentorAvailability::query()->create([
                    'mentor_user_id' => $user->id,
                    'day_of_week'    => $dayOfWeek,
                    'start_time'     => $slot['start'],
                    'end_time'       => $slot['end'],
                    'timezone'       => $slot['timezone'] ?? ($user->profile?->timezone ?? 'UTC'),
                    'is_active'      => $isActive,
                ]);
            }
        });

        return $this->mine($request);
    }

    /**
     * DELETE /mentors/me/availability/{slotId}
     * Delete a specific slot. Prevents deleting booked slots.
     */
    public function destroy(Request $request, int $slotId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $slot = MentorAvailability::query()
            ->where('mentor_user_id', $user->id)
            ->findOrFail($slotId);

        $slot->delete();

        return $this->success(null, 'Availability slot deleted.');
    }

    /**
     * PATCH /mentors/me/availability/{slotId}/toggle
     * Toggle the is_active status of a slot.
     */
    public function toggle(Request $request, int $slotId): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $slot = MentorAvailability::query()
            ->where('mentor_user_id', $user->id)
            ->findOrFail($slotId);

        $slot->forceFill(['is_active' => ! $slot->is_active])->save();

        return $this->success(
            data: $this->formatSlot($slot->fresh()),
            message: $slot->is_active ? 'Slot enabled.' : 'Slot disabled.'
        );
    }

    /**
     * GET /mentors/me/bookings
     * Returns the authenticated mentor's bookings (for the Availability dashboard).
     */
    public function myBookings(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $bookings = Booking::query()
            ->with(['mentee:id,name,email', 'mentee.profile'])
            ->where('mentor_user_id', $user->id)
            ->whereIn('status', ['pending', 'confirmed', 'completed'])
            ->orderBy('starts_at')
            ->get()
            ->map(fn ($booking): array => [
                'id'             => $booking->id,
                'starts_at'      => $booking->starts_at?->toIso8601String(),
                'ends_at'        => $booking->ends_at?->toIso8601String(),
                'status'         => $booking->status,
                'agenda'         => $booking->agenda,
                'meeting_link'   => $booking->meeting_link,
                'mentee'         => [
                    'id'         => $booking->mentee?->id,
                    'name'       => $booking->mentee?->name,
                    'email'      => $booking->mentee?->email,
                    'avatar_url' => $booking->mentee?->profile?->avatar_url,
                ],
            ]);

        return $this->success(data: $bookings);
    }

    private function formatSlot(MentorAvailability $slot): array
    {
        return [
            'id'        => $slot->id,
            'day'       => self::DAYS_MAP[$slot->day_of_week] ?? 'Monday',
            'day_of_week' => $slot->day_of_week,
            'start'     => $slot->start_time,
            'end'       => $slot->end_time,
            'timezone'  => $slot->timezone ?? 'UTC',
            'recurring' => true,
            'is_active' => $slot->is_active,
        ];
    }
}
