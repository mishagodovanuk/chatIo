<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Application\Messaging\SendMessageAndBroadcast;
use App\Application\Messaging\StoreMessageAttachments;
use App\Domain\Messaging\Message;
use App\Domain\Messaging\MessageRepositoryInterface;
use App\Events\MessageSent;
use DateTimeImmutable;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MessagingFlowTest extends TestCase
{
    public function test_send_message_and_broadcast_uses_repository_and_dispatches_event(): void
    {
        $storedMessage = new Message(
            id: 1,
            senderId: 1,
            recipientId: 2,
            body: 'Test message',
            createdAt: new DateTimeImmutable,
        );

        $repository = $this->createMock(MessageRepositoryInterface::class);
        $repository->expects($this->once())
            ->method('store')
            ->willReturn($storedMessage);

        $storeAttachments = $this->createMock(StoreMessageAttachments::class);
        $storeAttachments->expects($this->once())
            ->method('execute')
            ->with(1, [])
            ->willReturn([]);

        Event::fake();

        $service = new SendMessageAndBroadcast($repository, $storeAttachments);

        $service->execute(1, [
            'recipient_id' => 2,
            'body' => 'Test message',
        ], []);

        Event::assertDispatched(MessageSent::class, function (MessageSent $event) use ($storedMessage) {
            return $event->message === $storedMessage;
        });
    }
}
