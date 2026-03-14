<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure;

use App\Domain\Messaging\Message;
use App\Infrastructure\Messaging\EloquentMessageRepository;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentMessageRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private EloquentMessageRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new EloquentMessageRepository;
    }

    public function test_store_persists_message_and_returns_domain_instance(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $message = new Message(
            id: null,
            senderId: $user1->id,
            recipientId: $user2->id,
            body: 'Test body',
            createdAt: new DateTimeImmutable,
        );

        $stored = $this->repository->store($message);

        $this->assertNotNull($stored->id);
        $this->assertSame($user1->id, $stored->senderId);
        $this->assertSame($user2->id, $stored->recipientId);
        $this->assertSame('Test body', $stored->body);
        $this->assertDatabaseHas('messages', [
            'sender_id' => $user1->id,
            'recipient_id' => $user2->id,
            'body' => 'Test body',
        ]);
    }

    public function test_for_user_conversation_returns_messages_between_two_users_ordered_by_created_at(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $this->repository->store(new Message(null, $user1->id, $user2->id, 'First', new DateTimeImmutable));
        $this->repository->store(new Message(null, $user2->id, $user1->id, 'Second', new DateTimeImmutable));

        $conversation = $this->repository->forUserConversation($user1->id, $user2->id);
        $list = is_array($conversation) ? $conversation : iterator_to_array($conversation);

        $this->assertCount(2, $list);
        $this->assertSame('First', $list[0]->body);
        $this->assertSame('Second', $list[1]->body);
    }

    public function test_unread_for_user_returns_only_unread_messages_for_recipient(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $msg = $this->repository->store(new Message(
            null, $sender->id, $recipient->id, 'Unread', new DateTimeImmutable, null
        ));

        $unread = $this->repository->unreadForUser($recipient->id);
        $arr = is_array($unread) ? $unread : iterator_to_array($unread);
        $this->assertCount(1, $arr);
        $this->assertSame($msg->id, $arr[0]->id);

        $this->repository->markAsRead([$msg->id]);
        $unreadAfter = $this->repository->unreadForUser($recipient->id);
        $arrAfter = is_array($unreadAfter) ? $unreadAfter : iterator_to_array($unreadAfter);
        $this->assertCount(0, $arrAfter);
    }

    public function test_unread_message_ids_from_returns_ids_from_sender_to_recipient(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $m1 = $this->repository->store(new Message(null, $sender->id, $recipient->id, 'A', new DateTimeImmutable, null));
        $this->repository->store(new Message(null, $sender->id, $recipient->id, 'B', new DateTimeImmutable, null));

        $ids = $this->repository->unreadMessageIdsFrom($recipient->id, $sender->id);
        $this->assertCount(2, $ids);
        $this->assertContains($m1->id, $ids);
    }

    public function test_mark_as_read_updates_read_at(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $m = $this->repository->store(new Message(null, $user1->id, $user2->id, 'X', new DateTimeImmutable, null));

        $this->repository->markAsRead([$m->id]);

        $this->assertDatabaseHas('messages', ['id' => $m->id]);
        $this->assertNotNull(\App\Models\Message::find($m->id)->read_at);
    }

    public function test_mark_as_read_empty_array_does_nothing(): void
    {
        $this->repository->markAsRead([]);
        $this->assertTrue(true);
    }
}
