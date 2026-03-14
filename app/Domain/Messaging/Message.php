<?php

declare(strict_types=1);

namespace App\Domain\Messaging;

use DateTimeImmutable;

class Message
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $senderId,
        public readonly int $recipientId,
        public readonly string $body,
        public readonly DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $readAt = null,
        public readonly ?int $replyToId = null,
    ) {}

    public function markAsRead(DateTimeImmutable $readAt): self
    {
        return new self(
            id: $this->id,
            senderId: $this->senderId,
            recipientId: $this->recipientId,
            body: $this->body,
            createdAt: $this->createdAt,
            readAt: $readAt,
            replyToId: $this->replyToId,
        );
    }
}
