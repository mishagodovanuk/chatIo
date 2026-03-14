<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

use App\Domain\Messaging\Message as DomainMessage;
use App\Domain\Messaging\MessageRepositoryInterface;
use App\Models\Message as EloquentMessage;
use DateTimeImmutable;

class EloquentMessageRepository implements MessageRepositoryInterface
{
    /**
     * @throws \Exception
     */
    public function store(DomainMessage $message): DomainMessage
    {
        $eloquent = EloquentMessage::create([
            'sender_id' => $message->senderId,
            'recipient_id' => $message->recipientId,
            'body' => $message->body,
            'read_at' => $message->readAt?->format('Y-m-d H:i:s'),
            'reply_to_id' => $message->replyToId,
        ]);

        return $this->mapToDomain($eloquent);
    }

    public function forUserConversation(int $authUserId, int $otherUserId): iterable
    {
        $messages = EloquentMessage::query()
            ->where(function ($query) use ($authUserId, $otherUserId) {
                $query->where('sender_id', $authUserId)
                    ->where('recipient_id', $otherUserId);
            })
            ->orWhere(function ($query) use ($authUserId, $otherUserId) {
                $query->where('sender_id', $otherUserId)
                    ->where('recipient_id', $authUserId);
            })
            ->orderBy('created_at')
            ->get();

        return $messages->map(fn (EloquentMessage $message) => $this->mapToDomain($message));
    }

    public function unreadForUser(int $userId): iterable
    {
        $messages = EloquentMessage::query()
            ->where('recipient_id', $userId)
            ->whereNull('read_at')
            ->orderBy('created_at')
            ->get();

        return $messages->map(fn (EloquentMessage $message) => $this->mapToDomain($message));
    }

    public function unreadMessageIdsFrom(int $recipientId, int $senderId): array
    {
        return EloquentMessage::query()
            ->where('recipient_id', $recipientId)
            ->where('sender_id', $senderId)
            ->whereNull('read_at')
            ->pluck('id')
            ->all();
    }

    public function markAsRead(array $messageIds): void
    {
        if ($messageIds === []) {
            return;
        }

        EloquentMessage::query()
            ->whereIn('id', $messageIds)
            ->update(['read_at' => now()]);
    }

    /**
     * @throws \Exception
     */
    private function mapToDomain(EloquentMessage $message): DomainMessage
    {
        $createdAt = $message->created_at instanceof \DateTimeInterface
            ? new DateTimeImmutable($message->created_at->format(\DateTimeInterface::ATOM))
            : new DateTimeImmutable((string) $message->created_at);
        $readAt = $message->read_at instanceof \DateTimeInterface
            ? new DateTimeImmutable($message->read_at->format(\DateTimeInterface::ATOM))
            : ($message->read_at ? new DateTimeImmutable((string) $message->read_at) : null);

        return new DomainMessage(
            id: $message->id,
            senderId: $message->sender_id,
            recipientId: $message->recipient_id,
            body: $message->body,
            createdAt: $createdAt,
            readAt: $readAt,
            replyToId: $message->reply_to_id,
        );
    }
}
