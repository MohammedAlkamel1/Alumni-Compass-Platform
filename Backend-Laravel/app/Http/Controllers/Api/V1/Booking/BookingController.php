<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Booking;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\Booking\RescheduleBookingRequest;
use App\Http\Requests\Api\Booking\StoreBookingRequest;
use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\MentorAvailability;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class BookingController extends BaseApiController
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function slots(User $user): JsonResponse
    {
        $slots = MentorAvailability::query()
            ->where('mentor_user_id', $user->id)
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return $this->success(data: $slots);
    }

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $query = Booking::query()
            ->with(['mentor:id,name,email', 'mentee:id,name,email'])
            ->where(function ($q) use ($user): void {
                $q->where('mentor_user_id', $user->id)
                    ->orWhere('mentee_user_id', $user->id);
            });

        if ($request->filled('status')) {
            $status = strtolower(trim((string) $request->input('status')));
            $query->where(\Illuminate\Support\Facades\DB::raw('LOWER(status)'), $status);
        }

        $perPage = (int) $request->input('per_page', 15);
        $bookings = $query->orderByDesc('starts_at')->paginate($perPage);

        return $this->success(
            data: $bookings->items(),
            meta: [
                'pagination' => [
                    'current_page' => $bookings->currentPage(),
                    'per_page'     => $bookings->perPage(),
                    'total'        => $bookings->total(),
                    'last_page'    => $bookings->lastPage(),
                ],
            ]
        );
    }

    public function show(Request $request, Booking $booking): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ((int) $booking->mentor_user_id !== (int) $user->id && (int) $booking->mentee_user_id !== (int) $user->id) {
            return $this->error('You are not authorized to view this booking.', Response::HTTP_FORBIDDEN);
        }

        $booking->load([
            'mentor.profile',
            'mentee.profile',
        ]);

        $data = [
            'id'             => $booking->id,
            'mentor_user_id' => $booking->mentor_user_id,
            'mentee_user_id' => $booking->mentee_user_id,
            'starts_at'      => $booking->starts_at?->toIso8601String() ?? $booking->starts_at,
            'ends_at'        => $booking->ends_at?->toIso8601String() ?? $booking->ends_at,
            'status'         => $booking->status,
            'meeting_link'   => $booking->meeting_link,
            'agenda'         => $booking->agenda,
            'mentor'         => [
                'id'         => $booking->mentor->id,
                'name'       => $booking->mentor->name,
                'avatar'     => $booking->mentor->profile?->avatar_url,
                'avatar_url' => $booking->mentor->profile?->avatar_url,
            ],
            'mentee' => [
                'id'         => $booking->mentee->id,
                'name'       => $booking->mentee->name,
                'avatar'     => $booking->mentee->profile?->avatar_url,
                'avatar_url' => $booking->mentee->profile?->avatar_url,
            ],
        ];

        return $this->success($data);
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        /** @var User $mentee */
        $mentee   = $request->user();
        $mentorId = (int) $request->integer('mentor_user_id');
        $startsAt = (string) $request->input('starts_at');
        $endsAt   = (string) $request->input('ends_at');

        $mentor = User::query()->with('roles')->findOrFail($mentorId);
        if (! $mentor->roles->contains('slug', 'mentor')) {
            return $this->error('Selected user is not a mentor.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if ($this->hasBookingConflict($mentorId, $startsAt, $endsAt) || $this->hasBookingConflict($mentee->id, $startsAt, $endsAt, false)) {
            return $this->error('Time slot is not available.', Response::HTTP_CONFLICT);
        }

        $booking = DB::transaction(function () use ($request, $mentorId, $mentee, $mentor): Booking {
            $booking = Booking::query()->create([
                'mentor_user_id' => $mentorId,
                'mentee_user_id' => $mentee->id,
                'starts_at'      => $request->input('starts_at'),
                'ends_at'        => $request->input('ends_at'),
                'status'         => 'pending',
                'agenda'         => $request->input('agenda'),
                'price_cents'    => $request->input('price_cents'),
                'currency'       => $request->input('currency', 'USD'),
            ]);

            $this->recordEvent($booking->id, $mentee->id, 'created', [
                'starts_at' => $booking->starts_at,
                'ends_at'   => $booking->ends_at,
            ]);

            // Notify mentor of new booking request
            $this->notifications->create(
                userId: $mentorId,
                type:   'booking',
                title:  'New Booking Request',
                body:   "{$mentee->name} has requested a session with you.",
                data:   [
                    'booking_id' => $booking->id,
                    'url'        => "/bookings/{$booking->id}",
                ]
            );

            // Notify mentee that request was sent
            $this->notifications->create(
                userId: $mentee->id,
                type:   'booking',
                title:  'Booking Request Sent',
                body:   "Your session request with {$mentor->name} is pending confirmation.",
                data:   [
                    'booking_id' => $booking->id,
                    'url'        => "/bookings/{$booking->id}",
                ]
            );

            return $booking->load(['mentor:id,name,email', 'mentee:id,name,email']);
        });

        return $this->success($booking, 'Booking created successfully.', Response::HTTP_CREATED);
    }

    public function confirm(Request $request, Booking $booking): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ((int) $booking->mentor_user_id !== (int) $user->id) {
            return $this->error('Only mentor can confirm this booking.', Response::HTTP_FORBIDDEN);
        }

        if ($booking->status !== 'pending') {
            return $this->error('Only pending bookings can be confirmed.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $booking->forceFill([
            'status'       => 'confirmed',
            'confirmed_at' => now(),
        ])->save();

        $this->recordEvent($booking->id, $user->id, 'confirmed');

        // Auto-create a direct conversation between mentor and mentee if one doesn't exist
        $this->ensureConversationExists((int) $booking->mentor_user_id, (int) $booking->mentee_user_id);

        // Notify mentee that booking was accepted
        $this->notifications->create(
            userId: (int) $booking->mentee_user_id,
            type:   'booking',
            title:  'Booking Accepted',
            body:   "{$user->name} has accepted your session request.",
            data:   [
                'booking_id' => $booking->id,
                'url'        => "/bookings/{$booking->id}",
            ]
        );

        return $this->success($booking->fresh(), 'Booking confirmed.');
    }

    public function cancel(Request $request, Booking $booking): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $isParticipant = in_array($user->id, [(int) $booking->mentor_user_id, (int) $booking->mentee_user_id], true);
        if (! $isParticipant) {
            return $this->error('You are not allowed to cancel this booking.', Response::HTTP_FORBIDDEN);
        }

        if (in_array($booking->status, ['cancelled', 'completed'], true)) {
            return $this->error('Booking cannot be cancelled.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $booking->forceFill([
            'status'       => 'cancelled',
            'cancelled_by' => $user->id,
            'cancelled_at' => now(),
        ])->save();

        $this->recordEvent($booking->id, $user->id, 'cancelled');

        // Notify the other participant
        $otherUserId = (int) $user->id === (int) $booking->mentor_user_id
            ? (int) $booking->mentee_user_id
            : (int) $booking->mentor_user_id;

        $this->notifications->create(
            userId: $otherUserId,
            type:   'booking',
            title:  'Booking Cancelled',
            body:   "{$user->name} has cancelled the session.",
            data:   [
                'booking_id' => $booking->id,
                'url'        => "/bookings/{$booking->id}",
            ]
        );

        return $this->success($booking->fresh(), 'Booking cancelled.');
    }

    public function reschedule(RescheduleBookingRequest $request, Booking $booking): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $isParticipant = in_array($user->id, [(int) $booking->mentor_user_id, (int) $booking->mentee_user_id], true);
        if (! $isParticipant) {
            return $this->error('You are not allowed to reschedule this booking.', Response::HTTP_FORBIDDEN);
        }

        if (! in_array($booking->status, ['pending', 'confirmed'], true)) {
            return $this->error('Booking cannot be rescheduled.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $startsAt = (string) $request->input('starts_at');
        $endsAt   = (string) $request->input('ends_at');
        if ($this->hasBookingConflict((int) $booking->mentor_user_id, $startsAt, $endsAt, true, $booking->id)) {
            return $this->error('Mentor has a conflicting booking.', Response::HTTP_CONFLICT);
        }
        if ($this->hasBookingConflict((int) $booking->mentee_user_id, $startsAt, $endsAt, false, $booking->id)) {
            return $this->error('Mentee has a conflicting booking.', Response::HTTP_CONFLICT);
        }

        $newBooking = DB::transaction(function () use ($request, $booking, $user): Booking {
            $booking->forceFill([
                'status'       => 'cancelled',
                'cancelled_by' => $user->id,
                'cancelled_at' => now(),
            ])->save();
            $this->recordEvent($booking->id, $user->id, 'rescheduled_from');

            $created = Booking::query()->create([
                'mentor_user_id'  => $booking->mentor_user_id,
                'mentee_user_id'  => $booking->mentee_user_id,
                'reschedule_of_id' => $booking->id,
                'starts_at'       => $request->input('starts_at'),
                'ends_at'         => $request->input('ends_at'),
                'status'          => 'pending',
                'agenda'          => $request->input('agenda', $booking->agenda),
                'price_cents'     => $booking->price_cents,
                'currency'        => $booking->currency,
            ]);
            $this->recordEvent($created->id, $user->id, 'rescheduled_to', [
                'from_booking_id' => $booking->id,
            ]);

            // Notify the other participant of the reschedule
            $otherUserId = (int) $user->id === (int) $booking->mentor_user_id
                ? (int) $booking->mentee_user_id
                : (int) $booking->mentor_user_id;

            $this->notifications->create(
                userId: $otherUserId,
                type:   'booking',
                title:  'Session Rescheduled',
                body:   "{$user->name} has proposed a new time for your session.",
                data:   [
                    'booking_id' => $created->id,
                    'url'        => "/bookings/{$created->id}",
                ]
            );

            return $created->load(['mentor:id,name,email', 'mentee:id,name,email']);
        });

        return $this->success($newBooking, 'Booking rescheduled successfully.', Response::HTTP_CREATED);
    }

    private function hasBookingConflict(
        int $userId,
        string $startsAt,
        string $endsAt,
        bool $isMentor = true,
        ?int $exceptBookingId = null
    ): bool {
        $column = $isMentor ? 'mentor_user_id' : 'mentee_user_id';

        $query = Booking::query()
            ->where($column, $userId)
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt);

        if ($exceptBookingId !== null) {
            $query->where('id', '!=', $exceptBookingId);
        }

        return $query->exists();
    }

    private function recordEvent(int $bookingId, ?int $actorUserId, string $type, ?array $payload = null): void
    {
        BookingEvent::query()->create([
            'booking_id'    => $bookingId,
            'actor_user_id' => $actorUserId,
            'event_type'    => $type,
            'payload'       => $payload,
            'created_at'    => now(),
        ]);
    }

    /**
     * Idempotently create a direct conversation between two users.
     * Never creates a duplicate if one already exists.
     */
    private function ensureConversationExists(int $mentorUserId, int $menteeUserId): void
    {
        $exists = Conversation::query()
            ->where('type', 'direct')
            ->whereHas('participants', fn ($q) => $q->where('user_id', $mentorUserId))
            ->whereHas('participants', fn ($q) => $q->where('user_id', $menteeUserId))
            ->exists();

        if ($exists) {
            return;
        }

        DB::transaction(function () use ($mentorUserId, $menteeUserId): void {
            $conversation = Conversation::query()->create([
                'type'            => 'direct',
                'created_by'      => $mentorUserId,
                'last_message_at' => null,
            ]);

            ConversationParticipant::query()->insert([
                [
                    'conversation_id' => $conversation->id,
                    'user_id'         => $mentorUserId,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ],
                [
                    'conversation_id' => $conversation->id,
                    'user_id'         => $menteeUserId,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ],
            ]);
        });
    }
}
