<?php

declare(strict_types=1);

namespace Tests\Unit\Application;

use App\Application\Messaging\StoreMessageAttachments;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoreMessageAttachmentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_execute_with_empty_files_returns_empty_array(): void
    {
        $user = User::factory()->create();
        $message = Message::create([
            'sender_id' => $user->id,
            'recipient_id' => $user->id,
            'body' => 'x',
        ]);
        $useCase = new StoreMessageAttachments;

        $result = $useCase->execute($message->id, []);

        $this->assertSame([], $result);
    }

    public function test_execute_stores_file_and_returns_attachment_array(): void
    {
        $user = User::factory()->create();
        $message = Message::create([
            'sender_id' => $user->id,
            'recipient_id' => $user->id,
            'body' => 'x',
        ]);
        $file = UploadedFile::fake()->createWithContent('doc.pdf', '%PDF-1.4');
        $file->mimeType('application/pdf');

        $useCase = new StoreMessageAttachments;
        $result = $useCase->execute($message->id, [$file]);

        $this->assertCount(1, $result);
        $this->assertArrayHasKey('id', $result[0]);
        $this->assertSame('file', $result[0]['type']);
        $this->assertArrayHasKey('url', $result[0]);
        $this->assertSame('doc.pdf', $result[0]['original_name']);
        $this->assertDatabaseHas('message_attachments', [
            'message_id' => $message->id,
            'original_name' => 'doc.pdf',
        ]);
    }

    public function test_execute_stores_image_with_meta_when_possible(): void
    {
        $user = User::factory()->create();
        $message = Message::create([
            'sender_id' => $user->id,
            'recipient_id' => $user->id,
            'body' => 'x',
        ]);
        $file = UploadedFile::fake()->image('photo.png', 100, 200);

        $useCase = new StoreMessageAttachments;
        $result = $useCase->execute($message->id, [$file]);

        $this->assertCount(1, $result);
        $this->assertSame('image', $result[0]['type']);
        $this->assertArrayHasKey('meta', $result[0]);
        if ($result[0]['meta'] !== null) {
            $this->assertArrayHasKey('width', $result[0]['meta']);
            $this->assertArrayHasKey('height', $result[0]['meta']);
        }
    }
}
