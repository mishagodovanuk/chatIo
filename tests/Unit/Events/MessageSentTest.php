<?php

declare(strict_types=1);

namespace Tests\Unit\Events;

use App\Domain\Messaging\Message;
use App\Events\MessageSent;
use App\Models\MessageAttachment;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageSentTest extends TestCase
{
    use RefreshDatabase;

    public function test_broadcast_on_returns_recipient_and_sender_channels(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $message = new Message(
            1,
            $user1->id,
            $user2->id,
            'Hi',
            new DateTimeImmutable,
        );
        $event = new MessageSent($message);

        $channels = $event->broadcastOn();

        $this->assertCount(2, $channels);
        $names = array_map(fn ($ch) => $ch->name, $channels);
        $this->assertContains('private-messages.'.$user2->id, $names);
        $this->assertContains('private-messages.'.$user1->id, $names);
    }

    public function test_broadcast_as_returns_message_sent(): void
    {
        $message = new Message(1, 1, 2, 'x', new DateTimeImmutable);
        $event = new MessageSent($message);
        $this->assertSame('MessageSent', $event->broadcastAs());
    }

    public function test_broadcast_with_includes_message_and_attachments(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $parentMessage = \App\Models\Message::create([
            'sender_id' => $user2->id,
            'recipient_id' => $user1->id,
            'body' => 'Parent',
        ]);
        $eloquentMessage = \App\Models\Message::create([
            'sender_id' => $user1->id,
            'recipient_id' => $user2->id,
            'body' => 'Body',
            'reply_to_id' => $parentMessage->id,
        ]);
        $message = new Message(
            $eloquentMessage->id,
            $user1->id,
            $user2->id,
            'Body',
            new DateTimeImmutable($eloquentMessage->created_at->format(\DateTimeInterface::ATOM)),
            null,
            $parentMessage->id,
        );
        MessageAttachment::create([
            'message_id' => $eloquentMessage->id,
            'type' => 'image',
            'path' => 'attachments/'.$eloquentMessage->id.'/uuid.png',
            'original_name' => 'pic.png',
            'mime_type' => 'image/png',
            'size' => 100,
            'meta' => null,
        ]);
        $event = new MessageSent($message);

        $payload = $event->broadcastWith();

        $this->assertArrayHasKey('message', $payload);
        $this->assertSame($eloquentMessage->id, $payload['message']['id']);
        $this->assertSame($user1->id, $payload['message']['senderId']);
        $this->assertSame($user2->id, $payload['message']['recipientId']);
        $this->assertSame('Body', $payload['message']['body']);
        $this->assertSame($parentMessage->id, $payload['message']['replyToId']);
        $this->assertIsArray($payload['message']['attachments']);
    }
}
