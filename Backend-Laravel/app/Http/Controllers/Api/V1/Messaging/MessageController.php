<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Messaging;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\Messaging\SendMessageRequest;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use App\Models\User;
use App\Services\Notification\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class MessageController extends BaseApiController
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request, Conversation $conversation): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $isParticipant = ConversationParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->exists();

        if (! $isParticipant) {
            return $this->error('Forbidden.', Response::HTTP_FORBIDDEN);
        }

        $messages = Message::query()
            ->where('conversation_id', $conversation->id)
            ->whereNull('deleted_at')
            ->with(['sender:id,name,email', 'sender.profile:user_id,avatar_url'])
            ->orderBy('id')
            ->paginate(50);

        $items = collect($messages->items())->map(fn (Message $msg) => [
            'id'             => $msg->id,
            'conversation_id' => $msg->conversation_id,
            'sender_id'      => $msg->sender_user_id,
            'sender_user_id' => $msg->sender_user_id,
            'body'           => $msg->body,
            'message_type'   => $msg->message_type,
            'read_at'        => $msg->read_at?->toIso8601String(),
            'created_at'     => $msg->created_at?->toIso8601String(),
            'sender'         => $msg->sender ? [
                'id'         => $msg->sender->id,
                'name'       => $msg->sender->name,
                'email'      => $msg->sender->email,
                'avatar_url' => $msg->sender->profile?->avatar_url,
            ] : null,
        ]);

        return $this->success(
            data: $items,
            meta: [
                'pagination' => [
                    'current_page' => $messages->currentPage(),
                    'per_page'     => $messages->perPage(),
                    'total'        => $messages->total(),
                    'last_page'    => $messages->lastPage(),
                ],
            ]
        );
    }

    public function store(SendMessageRequest $request, Conversation $conversation): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $participant = ConversationParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $participant) {
            return $this->error('Forbidden.', Response::HTTP_FORBIDDEN);
        }

        $message = DB::transaction(function () use ($request, $conversation, $user): Message {
            $created = Message::query()->create([
                'conversation_id' => $conversation->id,
                'sender_user_id'  => $user->id,
                'body'            => $request->string('body')->toString(),
                'message_type'    => $request->string('message_type')->toString() ?: 'text',
                'metadata'        => $request->input('metadata'),
            ]);

            $conversation->forceFill(['last_message_at' => now()])->save();

            ConversationParticipant::query()
                ->where('conversation_id', $conversation->id)
                ->where('user_id', $user->id)
                ->update(['last_read_at' => now()]);

            // Notify other participants in the conversation
            $otherParticipants = ConversationParticipant::query()
                ->where('conversation_id', $conversation->id)
                ->where('user_id', '!=', $user->id)
                ->get();

            $preview = mb_substr((string) $request->string('body')->toString(), 0, 80);
            if (mb_strlen((string) $request->string('body')->toString()) > 80) {
                $preview .= '…';
            }

            foreach ($otherParticipants as $other) {
                $this->notifications->create(
                    userId: (int) $other->user_id,
                    type:   'message',
                    title:  "New message from {$user->name}",
                    body:   $preview,
                    data:   [
                        'conversation_id' => $conversation->id,
                        'message_id'      => $created->id,
                        'url'             => "/chat/{$conversation->id}",
                    ]
                );
            }

            return $created->load(['sender:id,name,email', 'sender.profile:user_id,avatar_url']);
        });

        // Return normalized message shape
        $msg = $message;
        $normalized = [
            'id'              => $msg->id,
            'conversation_id' => $msg->conversation_id,
            'sender_id'       => $msg->sender_user_id,
            'sender_user_id'  => $msg->sender_user_id,
            'body'            => $msg->body,
            'message_type'    => $msg->message_type,
            'read_at'         => $msg->read_at?->toIso8601String(),
            'created_at'      => $msg->created_at?->toIso8601String(),
            'sender'          => $msg->sender ? [
                'id'         => $msg->sender->id,
                'name'       => $msg->sender->name,
                'email'      => $msg->sender->email,
                'avatar_url' => $msg->sender->profile?->avatar_url,
            ] : null,
        ];

        return $this->success($normalized, 'Message sent.', Response::HTTP_CREATED);
    }

    public function markRead(Request $request, Conversation $conversation): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updated = ConversationParticipant::query()
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->update(['last_read_at' => now()]);

        if ($updated === 0) {
            return $this->error('Forbidden.', Response::HTTP_FORBIDDEN);
        }

        return $this->success(message: 'Conversation marked as read.');
    }
}
