<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Users\ListChatUsers;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListChatUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_all_users_except_auth_with_unread_count(): void
    {
        $auth = User::factory()->create();
        $other1 = User::factory()->create(['name' => 'Alice']);
        $other2 = User::factory()->create(['name' => 'Bob']);

        $useCase = new ListChatUsers;
        $users = $useCase->execute($auth);

        $this->assertCount(2, $users);
        $ids = $users->pluck('id')->all();
        $this->assertNotContains($auth->id, $ids);
        $this->assertContains($other1->id, $ids);
        $this->assertContains($other2->id, $ids);
    }

    public function test_unread_count_is_correct_for_messages_to_auth(): void
    {
        $auth = User::factory()->create();
        $sender = User::factory()->create();
        Message::create([
            'sender_id' => $sender->id,
            'recipient_id' => $auth->id,
            'body' => 'Unread',
            'read_at' => null,
        ]);
        Message::create([
            'sender_id' => $sender->id,
            'recipient_id' => $auth->id,
            'body' => 'Unread 2',
            'read_at' => null,
        ]);

        $useCase = new ListChatUsers;
        $users = $useCase->execute($auth);
        $row = $users->firstWhere('id', $sender->id);
        $this->assertNotNull($row);
        $this->assertSame(2, (int) $row->unread_count);
    }

    public function test_read_messages_not_counted_in_unread(): void
    {
        $auth = User::factory()->create();
        $sender = User::factory()->create();
        Message::create([
            'sender_id' => $sender->id,
            'recipient_id' => $auth->id,
            'body' => 'Read',
            'read_at' => now(),
        ]);

        $useCase = new ListChatUsers;
        $users = $useCase->execute($auth);
        $row = $users->firstWhere('id', $sender->id);
        $this->assertNotNull($row);
        $this->assertSame(0, (int) $row->unread_count);
    }
}
