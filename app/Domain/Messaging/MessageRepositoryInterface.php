<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

interface MessageRepositoryInterface
{
    /**
     * Persist a new message instance.
     */
    public function store(Message $message): Message;

    /**
     * Get conversation messages between two users ordered by creation time.
     *
     * @return iterable<Message>
     */
    public function forUserConversation(int $authUserId, int $otherUserId): iterable;

    /**
     * Get unread messages for the given recipient.
     *
     * @return iterable<Message>
     */
    public function unreadForUser(int $userId): iterable;

    /**
     * IDs of unread messages for the given recipient from the given sender.
     *
     * @return array<int>
     */
    public function unreadMessageIdsFrom(int $recipientId, int $senderId): array;

    /**
     * Mark messages as read by ID.
     *
     * @param  array<int>  $messageIds
     */
    public function markAsRead(array $messageIds): void;
}
