<?php

declare(strict_types=1);

namespace App\Application\Messaging;

use App\Domain\Messaging\MessageRepositoryInterface;
use App\Events\MessagesRead;
use App\Models\MessageAttachment;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;

class GetConversationForView
{
    public function __construct(
        private readonly MessageRepositoryInterface $messages,
    ) {}

    /**
     * Prepare data array for the conversation Inertia view.
     *
     * @return array<string, mixed>
     */
    public function execute(Authenticatable $authUser, User $otherUser): array
    {
        $authId = $authUser->getAuthIdentifier();
        $unreadIds = $this->messages->unreadMessageIdsFrom($authId, $otherUser->id);

        if ($unreadIds !== []) {
            $this->messages->markAsRead($unreadIds);
            MessagesRead::dispatch($authId, $otherUser->id, $unreadIds);
        }

        $conversation = $this->messages->forUserConversation($authId, $otherUser->id);
        $conversationList = collect($conversation)->values()->all();
        $messageById = collect($conversationList)->keyBy('id');
        $authName = $authUser->name ?? 'You';

        $messageIds = collect($conversationList)->pluck('id')->all();
        $attachmentsByMessage = MessageAttachment::query()
            ->whereIn('message_id', $messageIds)
            ->orderBy('id')
            ->get()
            ->groupBy('message_id')
            ->map(fn ($items) => $items->map(fn ($a) => $a->toArray())->values()->all())
            ->all();

        return [
            'user' => [
                'id' => $otherUser->id,
                'name' => $otherUser->name,
                'email' => $otherUser->email,
                'avatar_url' => $otherUser->avatar_url,
            ],
            'messages' => collect($conversationList)->map(function ($message) use ($authId, $otherUser, $messageById, $authName, $attachmentsByMessage) {
                $replyTo = null;

                if ($message->replyToId !== null) {
                    $parent = $messageById->get($message->replyToId);
                    $replyTo = [
                        'id' => $message->replyToId,
                        'body' => $parent ? mb_substr($parent->body, 0, 100) : '',
                        'sender_name' => $parent && $parent->senderId === $authId ? $authName : $otherUser->name,
                        'is_mine' => $parent && $parent->senderId === $authId,
                    ];
                }

                return [
                    'id' => $message->id,
                    'sender_id' => $message->senderId,
                    'recipient_id' => $message->recipientId,
                    'body' => $message->body,
                    'created_at' => $message->createdAt->format(DATE_ATOM),
                    'read_at' => $message->readAt?->format(DATE_ATOM),
                    'is_mine' => $message->senderId === $authId,
                    'reply_to_id' => $message->replyToId,
                    'reply_to' => $replyTo,
                    'attachments' => $attachmentsByMessage[$message->id] ?? [],
                ];
            })->values(),
        ];
    }
}
