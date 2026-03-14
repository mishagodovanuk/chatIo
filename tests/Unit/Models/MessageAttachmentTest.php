<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Enums\AttachmentType;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_to_array_includes_type_url_original_name(): void
    {
        $user = User::factory()->create();
        $message = Message::create([
            'sender_id' => $user->id,
            'recipient_id' => $user->id,
            'body' => 'x',
        ]);
        $attachment = MessageAttachment::create([
            'message_id' => $message->id,
            'type' => AttachmentType::Image,
            'path' => 'attachments/1/test.png',
            'original_name' => 'photo.png',
            'mime_type' => 'image/png',
            'size' => 100,
            'meta' => null,
        ]);

        $arr = $attachment->toArray();

        $this->assertSame('image', $arr['type']);
        $this->assertArrayHasKey('url', $arr);
        $this->assertSame('photo.png', $arr['original_name']);
        $this->assertSame(100, $arr['size']);
    }

    public function test_message_relation(): void
    {
        $user = User::factory()->create();
        $message = Message::create([
            'sender_id' => $user->id,
            'recipient_id' => $user->id,
            'body' => 'x',
        ]);
        $attachment = MessageAttachment::create([
            'message_id' => $message->id,
            'type' => AttachmentType::File,
            'path' => 'attachments/1/f.pdf',
            'original_name' => 'f.pdf',
            'mime_type' => 'application/pdf',
            'size' => 50,
            'meta' => null,
        ]);

        $this->assertSame($message->id, $attachment->message->id);
    }
}
