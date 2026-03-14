<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\MessagesRead;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ConversationTest extends TestCase
{
    use RefreshDatabase;

    public function test_conversation_page_requires_auth(): void
    {
        $other = User::factory()->create();

        $response = $this->get(route('conversations.show', $other));

        $response->assertRedirect(route('login'));
    }

    public function test_conversation_page_loads_with_messages_and_users(): void
    {
        $auth = User::factory()->create();
        $other = User::factory()->create(['name' => 'Other User']);
        Message::create([
            'sender_id' => $other->id,
            'recipient_id' => $auth->id,
            'body' => 'Hello',
        ]);

        $response = $this->actingAs($auth)
            ->get(route('conversations.show', $other));

        $response->assertOk();
        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Chat/Conversation')
            ->has('user')
            ->where('user.id', $other->id)
            ->has('messages', 1)
            ->has('users')
        );
    }

    public function test_opening_conversation_marks_messages_as_read_and_dispatches_messages_read(): void
    {
        Event::fake([MessagesRead::class]);
        $auth = User::factory()->create();
        $other = User::factory()->create();
        $msg = Message::create([
            'sender_id' => $other->id,
            'recipient_id' => $auth->id,
            'body' => 'Unread',
            'read_at' => null,
        ]);

        $this->actingAs($auth)->get(route('conversations.show', $other));

        $this->assertNotNull($msg->fresh()->read_at);
        Event::assertDispatched(MessagesRead::class, function (MessagesRead $e) use ($auth, $other, $msg) {
            return $e->readerId === $auth->id && $e->senderId === $other->id && in_array($msg->id, $e->messageIds, true);
        });
    }
}
