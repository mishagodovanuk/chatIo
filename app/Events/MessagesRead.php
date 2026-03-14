<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessagesRead implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @param  int  $readerId  ID of user who read the messages (recipient)
     * @param  int  $senderId  ID of the other user in conversation (original sender)
     * @param  array  $messageIds  IDs of messages that have just been marked as read
     */
    public function __construct(
        public readonly int $readerId,
        public readonly int $senderId,
        public readonly array $messageIds,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('messages.'.$this->senderId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'MessagesRead';
    }

    public function broadcastWith(): array
    {
        return [
            'readerId' => $this->readerId,
            'senderId' => $this->senderId,
            'messageIds' => $this->messageIds,
        ];
    }
}
