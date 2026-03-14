<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Messaging\GetConversationForView;
use App\Domain\Messaging\Message;
use App\Domain\Messaging\MessageRepositoryInterface;
use App\Events\MessagesRead;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class GetConversationForViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_execute_returns_user_and_messages_structure(): void
    {
        $auth = User::factory()->create(['name' => 'Auth User']);
        $other = User::factory()->create(['name' => 'Other User']);
        $repo = app(MessageRepositoryInterface::class);
        $repo->store(new Message(
            null, $other->id, $auth->id, 'Hello', new DateTimeImmutable, null, null
        ));

        $useCase = new GetConversationForView($repo);
        $result = $useCase->execute($auth, $other);

        $this->assertArrayHasKey('user', $result);
        $this->assertSame($other->id, $result['user']['id']);
        $this->assertSame('Other User', $result['user']['name']);
        $this->assertArrayHasKey('avatar_url', $result['user']);
        $this->assertArrayHasKey('messages', $result);
        $this->assertCount(1, $result['messages']);
        $this->assertSame('Hello', $result['messages'][0]['body']);
        $this->assertFalse($result['messages'][0]['is_mine']);
    }

    public function test_execute_marks_unread_messages_and_dispatches_messages_read(): void
    {
        Event::fake([MessagesRead::class]);
        $auth = User::factory()->create();
        $other = User::factory()->create();
        $repo = app(MessageRepositoryInterface::class);
        $msg = $repo->store(new Message(
            null, $other->id, $auth->id, 'Unread', new DateTimeImmutable, null, null
        ));

        $useCase = new GetConversationForView($repo);
        $useCase->execute($auth, $other);

        Event::assertDispatched(MessagesRead::class, function (MessagesRead $e) use ($auth, $other, $msg) {
            return $e->readerId === $auth->id
                && $e->senderId === $other->id
                && in_array($msg->id, $e->messageIds, true);
        });
        $this->assertNotNull(\App\Models\Message::find($msg->id)->read_at);
    }

    public function test_execute_with_reply_to_includes_reply_to_in_message(): void
    {
        $auth = User::factory()->create(['name' => 'Me']);
        $other = User::factory()->create(['name' => 'Them']);
        $repo = app(MessageRepositoryInterface::class);
        $parent = $repo->store(new Message(
            null, $auth->id, $other->id, 'Parent message', new DateTimeImmutable, null, null
        ));
        $repo->store(new Message(
            null, $other->id, $auth->id, 'Reply message', new DateTimeImmutable, null, $parent->id
        ));

        $useCase = new GetConversationForView($repo);
        $result = $useCase->execute($auth, $other);

        $replyMsg = collect($result['messages'])->firstWhere('body', 'Reply message');
        $this->assertNotNull($replyMsg);
        $this->assertSame($parent->id, $replyMsg['reply_to_id']);
        $this->assertArrayHasKey('reply_to', $replyMsg);
        $this->assertSame('Parent message', $replyMsg['reply_to']['body']);
    }
}
