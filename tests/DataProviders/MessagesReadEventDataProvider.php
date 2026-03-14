<?php

declare(strict_types=1);

namespace Tests\DataProviders;

final class MessagesReadEventDataProvider
{
    /**
     * @return array<string, array{int, int, list<int>}>
     */
    public static function broadcastPayloadProvider(): array
    {
        return [
            'single message' => [2, 1, [10]],
            'multiple messages' => [2, 1, [10, 20]],
        ];
    }
}
