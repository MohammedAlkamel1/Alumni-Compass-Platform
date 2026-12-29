<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Video;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class VideoController extends BaseApiController
{
    /**
     * GET /api/v1/video/history
     * Returns all bookings for the authenticated user that are confirmed or completed,
     * acting as the video session history.
     */
    public function history(Request $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $bookings = Booking::query()
            ->whereIn('status', ['confirmed', 'completed'])
            ->where(function ($q) use ($user): void {
                $q->where('mentor_user_id', $user->id)
                    ->orWhere('mentee_user_id', $user->id);
            })
            ->with(['mentor.profile', 'mentee.profile'])
            ->latest('starts_at')
            ->paginate(50);

        // Map the bookings to the structure the frontend expects
        $mapped = $bookings->getCollection()->map(function ($booking) {
            return [
                'id'               => $booking->id,
                'session_id'       => 'session-' . $booking->id,
                'booking_id'       => $booking->id,
                'mentor_id'        => $booking->mentor_user_id,
                'mentee_id'        => $booking->mentee_user_id,
                'status'           => $booking->status,
                'starts_at'        => $booking->starts_at?->toIso8601String(),
                'ends_at'          => $booking->ends_at?->toIso8601String(),
                'started_at'       => $booking->confirmed_at?->toIso8601String() ?? $booking->starts_at?->toIso8601String(),
                'duration_seconds' => $booking->starts_at && $booking->ends_at ? $booking->starts_at->diffInSeconds($booking->ends_at) : null,
                'mentor'           => [
                    'id'     => $booking->mentor->id,
                    'name'   => $booking->mentor->name,
                    'avatar' => $booking->mentor->profile?->avatar_url,
                ],
                'mentee'           => [
                    'id'     => $booking->mentee->id,
                    'name'   => $booking->mentee->name,
                    'avatar' => $booking->mentee->profile?->avatar_url,
                ],
            ];
        });

        $bookings->setCollection($mapped);

        return $this->success(data: $bookings);
    }

    /**
     * POST /api/v1/video/token
     * Returns a simple session token payload for WebRTC (no external provider required).
     */
    public function token(Request $request): JsonResponse
    {
        $request->validate([
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
        ]);

        $token = hash('sha256', $request->user()->id . '|' . $request->booking_id . '|' . now()->timestamp);

        return $this->success(data: [
            'token'      => $token,
            'booking_id' => $request->booking_id,
            'expires_at' => now()->addHours(2)->toIso8601String(),
        ]);
    }

    /**
     * POST /api/v1/video/session
     */
    public function createSession(Request $request): JsonResponse
    {
        $request->validate([
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
        ]);

        $booking = Booking::findOrFail($request->booking_id);

        return $this->success(data: [
            'session_id' => 'session-' . $booking->id . '-' . now()->timestamp,
            'booking_id' => $booking->id,
            'status'     => 'created',
        ], message: 'Session created.');
    }

    /**
     * GET /api/v1/video/session/{bookingId}
     */
    public function getSessionByBooking(int $bookingId): JsonResponse
    {
        $booking = Booking::with(['mentor.profile', 'mentee.profile'])
            ->findOrFail($bookingId);

        return $this->success(data: [
            'session_id' => 'session-' . $booking->id,
            'booking_id' => $booking->id,
            'mentor_id'  => $booking->mentor_user_id,
            'mentee_id'  => $booking->mentee_user_id,
            'booking'    => $booking,
            'status'     => $booking->status,
            'mentor'     => [
                'id'     => $booking->mentor->id,
                'name'   => $booking->mentor->name,
                'avatar' => $booking->mentor->profile?->avatar_url,
            ],
            'mentee'     => [
                'id'     => $booking->mentee->id,
                'name'   => $booking->mentee->name,
                'avatar' => $booking->mentee->profile?->avatar_url,
            ],
        ]);
    }

    /**
     * POST /api/v1/video/session/{sessionId}/join
     */
    public function joinSession(Request $request, string $sessionId): JsonResponse
    {
        $user = $request->user();
        $participants = Cache::get("video_session_{$sessionId}_participants", []);
        
        $exists = false;
        foreach ($participants as $p) {
            if ($p['user_id'] === $user->id) {
                $exists = true;
                break;
            }
        }
        
        if (!$exists) {
            $participants[] = [
                'user_id' => $user->id,
                'name'    => $user->name,
            ];
            Cache::put("video_session_{$sessionId}_participants", $participants, now()->addHours(4));
        }

        return $this->success(data: ['session_id' => $sessionId, 'joined' => true, 'status' => 'active'], message: 'Joined session.');
    }

    /**
     * POST /api/v1/video/session/{sessionId}/leave
     */
    public function leaveSession(Request $request, string $sessionId): JsonResponse
    {
        $user = $request->user();
        $participants = Cache::get("video_session_{$sessionId}_participants", []);
        
        $participants = array_values(array_filter($participants, function ($p) use ($user) {
            return $p['user_id'] !== $user->id;
        }));
        
        Cache::put("video_session_{$sessionId}_participants", $participants, now()->addHours(4));

        return $this->success(data: ['session_id' => $sessionId, 'left' => true], message: 'Left session.');
    }

    /**
     * POST /api/v1/video/session/{sessionId}/end
     */
    public function endSession(Request $request, string $sessionId): JsonResponse
    {
        $user = $request->user();
        $participants = Cache::get("video_session_{$sessionId}_participants", []);
        
        $participants = array_values(array_filter($participants, function ($p) use ($user) {
            return $p['user_id'] !== $user->id;
        }));
        
        Cache::put("video_session_{$sessionId}_participants", $participants, now()->addHours(4));

        // Clean up signals
        Cache::forget("video_session_{$sessionId}_signals");

        return $this->success(data: ['session_id' => $sessionId, 'ended' => true], message: 'Session ended.');
    }

    /**
     * POST /api/v1/video/complete
     */
    public function completeSession(Request $request): JsonResponse
    {
        $request->validate([
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
        ]);

        $booking = Booking::findOrFail($request->booking_id);
        $booking->forceFill([
            'status'       => 'completed',
            'completed_at' => now(),
        ])->save();

        return $this->success(data: $booking, message: 'Session marked as completed.');
    }

    /**
     * POST /api/v1/video/chat
     */
    public function sendChat(Request $request): JsonResponse
    {
        $request->validate([
            'session_id' => ['required', 'string'],
            'message'    => ['required', 'string', 'max:2000'],
        ]);

        $sessionId = $request->input('session_id');
        $message = $request->input('message');
        $user = $request->user();

        $chat = Cache::get("video_session_{$sessionId}_chat", []);
        $chat[] = [
            'sender'     => $user->name,
            'user_name'  => $user->name,
            'message'    => $message,
            'created_at' => now()->toIso8601String(),
        ];

        if (count($chat) > 200) {
            $chat = array_slice($chat, -200);
        }

        Cache::put("video_session_{$sessionId}_chat", $chat, now()->addHours(4));

        return $this->success(data: [
            'session_id' => $sessionId,
            'sender_id'  => $user->id,
            'message'    => $message,
            'sent_at'    => now()->toIso8601String(),
        ], message: 'Message sent.');
    }

    /**
     * GET /api/v1/video/chat/{sessionId}
     */
    public function getChatHistory(string $sessionId): JsonResponse
    {
        $chat = Cache::get("video_session_{$sessionId}_chat", []);
        return $this->success(data: $chat);
    }

    /**
     * GET /api/v1/video/session/{sessionId}/participants
     */
    public function getParticipants(string $sessionId): JsonResponse
    {
        $participants = Cache::get("video_session_{$sessionId}_participants", []);
        return $this->success(data: $participants);
    }

    /**
     * GET /api/v1/video/session/{sessionId}/statistics
     */
    public function getStatistics(string $sessionId): JsonResponse
    {
        $participants = Cache::get("video_session_{$sessionId}_participants", []);
        return $this->success(data: [
            'session_id'       => $sessionId,
            'duration_minutes' => 0,
            'participants'     => count($participants),
        ]);
    }

    /**
     * POST /api/v1/video/signal
     */
    public function signal(Request $request): JsonResponse
    {
        $request->validate([
            'session_id' => ['required', 'string'],
            'type'       => ['required', 'string'],
        ]);

        $sessionId = $request->input('session_id');
        $type = $request->input('type');
        $signalData = $request->input('data') ?? $request->input('payload');
        $user = $request->user();

        $signals = Cache::get("video_session_{$sessionId}_signals", []);
        
        $nextId = count($signals) > 0 ? max(array_column($signals, 'id')) + 1 : 1;
        
        $signals[] = [
            'id'           => $nextId,
            'session_id'   => $sessionId,
            'type'         => $type,
            'data'         => $signalData,
            'from_user_id' => $user->id,
            'created_at'   => now()->timestamp,
        ];

        if (count($signals) > 100) {
            $signals = array_slice($signals, -100);
        }

        Cache::put("video_session_{$sessionId}_signals", $signals, now()->addHours(4));

        return $this->success(data: ['queued' => true]);
    }

    /**
     * GET /api/v1/video/signal/{sessionId}/poll
     */
    public function pollSignals(string $sessionId, Request $request): JsonResponse
    {
        $after = (int) $request->query('after', 0);
        $allSignals = Cache::get("video_session_{$sessionId}_signals", []);
        
        $filtered = array_values(array_filter($allSignals, function ($sig) use ($after) {
            return $sig['id'] > $after;
        }));
        
        $lastId = count($allSignals) > 0 ? max(array_column($allSignals, 'id')) : $after;

        return $this->success(data: [
            'signals'    => $filtered,
            'session_id' => $sessionId,
            'last_id'    => $lastId,
        ]);
    }
}
