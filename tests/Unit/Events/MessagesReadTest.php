<?php

declare(strict_types=1);

namespace Tests\Unit\Events;

use App\Events\MessagesRead;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Tests\DataProviders\MessagesReadEventDataProvider;

class MessagesReadTest extends TestCase
{
    public function test_broadcast_on_returns_sender_channel(): void
    {
        $event = new MessagesRead(readerId: 2, senderId: 1, messageIds: [10, 11]);
        $channels = $event->broadcastOn();
        $this->assertCount(1, $channels);
        $this->assertSame('private-messages.1', $channels[0]->name);
    }

    public function test_broadcast_as_returns_messages_read(): void
    {
        $event = new MessagesRead(2, 1, [10]);
        $this->assertSame('MessagesRead', $event->broadcastAs());
    }

    #[DataProviderExternal(MessagesReadEventDataProvider::class, 'broadcastPayloadProvider')]
    public function test_broadcast_with_returns_reader_id_sender_id_and_message_ids(
        int $readerId,
        int $senderId,
        array $messageIds,
    ): void {
        $event = new MessagesRead($readerId, $senderId, $messageIds);
        $payload = $event->broadcastWith();
        $this->assertSame($readerId, $payload['readerId']);
        $this->assertSame($senderId, $payload['senderId']);
        $this->assertSame($messageIds, $payload['messageIds']);
    }
}
