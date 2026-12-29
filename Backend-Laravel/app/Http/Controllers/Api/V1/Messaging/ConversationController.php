<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Messaging;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\Messaging\CreateConversationRequest;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class ConversationController extends BaseApiController
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $conversations = Conversation::query()
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->with([
                'participants.user:id,name,email',
                'participants.user.profile:user_id,avatar_url',
            ])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(20);

        // Build a map of conversation_id => current user's last_read_at
        $participantRows = ConversationParticipant::query()
            ->whereIn('conversation_id', collect($conversations->items())->pluck('id'))
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('conversation_id');

        // Attach last_message and normalize participants for each conversation
        $items = collect($conversations->items())->map(function (Conversation $conv) use ($user, $participantRows) {
            $lastMessage = Message::query()
                ->where('conversation_id', $conv->id)
                ->whereNull('deleted_at')
                ->orderByDesc('id')
                ->first(['id', 'body', 'sender_user_id', 'created_at', 'read_at']);

            /** @var ConversationParticipant|null $myParticipant */
            $myParticipant = $participantRows->get($conv->id);
            $lastReadAt    = $myParticipant?->last_read_at;

            // Count messages sent by others that are newer than last_read_at
            $unreadCount = Message::query()
                ->where('conversation_id', $conv->id)
                ->whereNull('deleted_at')
                ->where('sender_user_id', '!=', $user->id)
                ->when($lastReadAt, fn ($q) => $q->where('created_at', '>', $lastReadAt))
                ->count();

            // Normalize participants: flatten user data into participant level
            $participants = $conv->participants->map(function (ConversationParticipant $p) {
                return [
                    'id'           => $p->user?->id,
                    'name'         => $p->user?->name,
                    'email'        => $p->user?->email,
                    'avatar_url'   => $p->user?->profile?->avatar_url,
                    'last_read_at' => $p->last_read_at?->toIso8601String(),
                ];
            });

            return [
                'id'              => $conv->id,
                'type'            => $conv->type,
                'last_message_at' => $conv->last_message_at?->toIso8601String(),
                'unread_count'    => $unreadCount,
                'participants'    => $participants,
                'last_message'    => $lastMessage ? [
                    'id'             => $lastMessage->id,
                    'body'           => $lastMessage->body,
                    'sender_user_id' => $lastMessage->sender_user_id,
                    'created_at'     => $lastMessage->created_at?->toIso8601String(),
                    'read_at'        => $lastMessage->read_at?->toIso8601String(),
                ] : null,
            ];
        });

        return $this->success(
            data: $items,
            meta: [
                'pagination' => [
                    'current_page' => $conversations->currentPage(),
                    'per_page'     => $conversations->perPage(),
                    'total'        => $conversations->total(),
                    'last_page'    => $conversations->lastPage(),
                ],
            ]
        );
    }

    public function store(CreateConversationRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $otherUserId = (int) $request->integer('participant_user_id');

        if ($otherUserId === (int) $user->id) {
            return $this->error('Participant must be another user.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $existing = Conversation::query()
            ->where('type', 'direct')
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->whereHas('participants', fn ($q) => $q->where('user_id', $otherUserId))
            ->first();

        if ($existing) {
            return $this->success($this->formatConversation($existing, $user->id), 'Conversation already exists.');
        }

        $created = DB::transaction(function () use ($user, $otherUserId): Conversation {
            User::query()->findOrFail($otherUserId);

            $conversation = Conversation::query()->create([
                'type'            => 'direct',
                'created_by'      => $user->id,
                'last_message_at' => null,
            ]);

            ConversationParticipant::query()->insert([
                [
                    'conversation_id' => $conversation->id,
                    'user_id'         => $user->id,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ],
                [
                    'conversation_id' => $conversation->id,
                    'user_id'         => $otherUserId,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ],
            ]);

            return $conversation->load([
                'participants.user:id,name,email',
                'participants.user.profile:user_id,avatar_url',
            ]);
        });

        return $this->success($this->formatConversation($created, $user->id), 'Conversation created.', Response::HTTP_CREATED);
    }

    /**
     * Normalize a single conversation for API output.
     */
    private function formatConversation(Conversation $conv, int $currentUserId): array
    {
        $conv->loadMissing([
            'participants.user:id,name,email',
            'participants.user.profile:user_id,avatar_url',
        ]);

        $lastMessage = Message::query()
            ->where('conversation_id', $conv->id)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->first(['id', 'body', 'sender_user_id', 'created_at', 'read_at']);

        $participants = $conv->participants->map(function (ConversationParticipant $p) {
            return [
                'id'           => $p->user?->id,
                'name'         => $p->user?->name,
                'email'        => $p->user?->email,
                'avatar_url'   => $p->user?->profile?->avatar_url,
                'last_read_at' => $p->last_read_at?->toIso8601String(),
            ];
        });

        return [
            'id'              => $conv->id,
            'type'            => $conv->type,
            'last_message_at' => $conv->last_message_at?->toIso8601String(),
            'unread_count'    => 0,
            'participants'    => $participants,
            'last_message'    => $lastMessage ? [
                'id'             => $lastMessage->id,
                'body'           => $lastMessage->body,
                'sender_user_id' => $lastMessage->sender_user_id,
                'created_at'     => $lastMessage->created_at?->toIso8601String(),
                'read_at'        => $lastMessage->read_at?->toIso8601String(),
            ] : null,
        ];
    }
}
