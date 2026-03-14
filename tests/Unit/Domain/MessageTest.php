<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Messaging\Message;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Tests\DataProviders\MessageDataProvider;

class MessageTest extends TestCase
{
    #[DataProviderExternal(MessageDataProvider::class, 'constructorArgsProvider')]
    public function test_constructor_sets_properties(
        ?int $id,
        int $senderId,
        int $recipientId,
        string $body,
        DateTimeImmutable $createdAt,
        ?DateTimeImmutable $readAt,
        ?int $replyToId,
    ): void {
        $message = new Message($id, $senderId, $recipientId, $body, $createdAt, $readAt, $replyToId);

        $this->assertSame($id, $message->id);
        $this->assertSame($senderId, $message->senderId);
        $this->assertSame($recipientId, $message->recipientId);
        $this->assertSame($body, $message->body);
        $this->assertSame($createdAt, $message->createdAt);
        $this->assertSame($readAt, $message->readAt);
        $this->assertSame($replyToId, $message->replyToId);
    }

    public function test_mark_as_read_returns_new_instance_with_read_at_set(): void
    {
        $message = new Message(
            id: 1,
            senderId: 1,
            recipientId: 2,
            body: 'Hi',
            createdAt: new DateTimeImmutable,
        );
        $readAt = new DateTimeImmutable('2026-03-13 14:00:00');

        $read = $message->markAsRead($readAt);

        $this->assertNotSame($message, $read);
        $this->assertSame($readAt, $read->readAt);
        $this->assertSame($message->id, $read->id);
        $this->assertSame($message->body, $read->body);
        $this->assertNull($message->readAt);
    }
}
