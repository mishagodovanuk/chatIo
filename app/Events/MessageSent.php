<?php

declare(strict_types=1);

namespace App\Events;

use App\Domain\Messaging\Message;
use App\Models\MessageAttachment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public readonly Message $message,
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('messages.'.$this->message->recipientId),
            new PrivateChannel('messages.'.$this->message->senderId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'MessageSent';
    }

    public function broadcastWith(): array
    {
        $attachments = MessageAttachment::query()
            ->where('message_id', $this->message->id)
            ->orderBy('id')
            ->get()
            ->map(fn ($a) => $a->toArray())
            ->all();

        return [
            'message' => [
                'id' => $this->message->id,
                'senderId' => $this->message->senderId,
                'recipientId' => $this->message->recipientId,
                'body' => $this->message->body,
                'createdAt' => $this->message->createdAt->format(DATE_ATOM),
                'replyToId' => $this->message->replyToId,
                'attachments' => $attachments,
            ],
        ];
    }
}
