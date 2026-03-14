<?php

declare(strict_types=1);

namespace App\Application\Messaging;

use App\Domain\Messaging\Message;
use App\Domain\Messaging\MessageRepositoryInterface;
use App\Events\MessageSent;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;

class SendMessageAndBroadcast
{
    public function __construct(
        private readonly MessageRepositoryInterface $messages,
        private readonly StoreMessageAttachments $storeAttachments,
    ) {}

    /**
     * @param  array{recipient_id: int, body: string, reply_to_id?: int|null}  $payload
     * @param  array<UploadedFile>  $files
     */
    public function execute(int $senderId, array $payload, array $files = []): void
    {
        $message = $this->messages->store(
            new Message(
                id: null,
                senderId: $senderId,
                recipientId: $payload['recipient_id'],
                body: $payload['body'],
                createdAt: new DateTimeImmutable,
                readAt: null,
                replyToId: $payload['reply_to_id'] ?? null,
            )
        );

        $this->storeAttachments->execute($message->id, $files);

        event(new MessageSent($message));
    }
}
