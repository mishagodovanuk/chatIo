<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use Tests\DataProviders\SendMessageValidationDataProvider;
use Tests\TestCase;

class SendMessageTest extends TestCase
{
    use RefreshDatabase;

    #[DataProviderExternal(SendMessageValidationDataProvider::class, 'validationErrorsProvider')]
    public function test_validation_errors(array $payload, string $expectedError): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();

        if ($expectedError === 'body') {
            $payload['recipient_id'] = $recipient->id;
        }

        $response = $this->actingAs($sender)->post(route('messages.store'), $payload);
        $response->assertSessionHasErrors($expectedError);
    }

    public function test_authenticated_user_can_send_message_and_event_is_dispatched(): void
    {
        Event::fake([MessageSent::class]);
        $sender = User::factory()->create();
        $recipient = User::factory()->create();

        $response = $this->actingAs($sender)->post(route('messages.store'), [
            'recipient_id' => $recipient->id,
            'body' => 'Hello there',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('messages', [
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'body' => 'Hello there',
        ]);
        Event::assertDispatched(MessageSent::class);
    }

    public function test_guest_cannot_send_message(): void
    {
        $recipient = User::factory()->create();

        $response = $this->post(route('messages.store'), [
            'recipient_id' => $recipient->id,
            'body' => 'Hello',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('messages', 0);
    }

    public function test_can_send_message_with_reply_to_id_in_same_conversation(): void
    {
        Event::fake([MessageSent::class]);
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $parent = Message::create([
            'sender_id' => $recipient->id,
            'recipient_id' => $sender->id,
            'body' => 'Original',
        ]);

        $response = $this->actingAs($sender)->post(route('messages.store'), [
            'recipient_id' => $recipient->id,
            'body' => 'Reply text',
            'reply_to_id' => $parent->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('messages', [
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'body' => 'Reply text',
            'reply_to_id' => $parent->id,
        ]);
    }

    public function test_validation_rejects_reply_to_id_from_other_conversation(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $otherUser = User::factory()->create();
        $messageInOtherConv = Message::create([
            'sender_id' => $otherUser->id,
            'recipient_id' => $recipient->id,
            'body' => 'Other',
        ]);

        $response = $this->actingAs($sender)->post(route('messages.store'), [
            'recipient_id' => $recipient->id,
            'body' => 'Reply',
            'reply_to_id' => $messageInOtherConv->id,
        ]);

        $response->assertSessionHasErrors('reply_to_id');
    }

    public function test_can_send_message_with_attachments_only_no_body(): void
    {
        Storage::fake('public');
        Event::fake([MessageSent::class]);
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $file = UploadedFile::fake()->createWithContent('doc.pdf', '%PDF-1.4');

        $response = $this->actingAs($sender)->post(route('messages.store'), [
            '_token' => app('session')->token(),
            'recipient_id' => $recipient->id,
            'body' => '',
            'attachments' => [$file],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('messages', [
            'sender_id' => $sender->id,
            'recipient_id' => $recipient->id,
            'body' => '',
        ]);
        $this->assertDatabaseHas('message_attachments', ['original_name' => 'doc.pdf']);
    }
}
