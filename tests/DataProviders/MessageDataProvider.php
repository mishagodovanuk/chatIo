<?php

declare(strict_types=1);

namespace Tests\DataProviders;

use DateTimeImmutable;

final class MessageDataProvider
{
    /**
     * @return array<string, array{int|null, int, int, string, DateTimeImmutable, ?DateTimeImmutable, ?int}>
     */
    public static function constructorArgsProvider(): array
    {
        $now = new DateTimeImmutable('2026-03-13 12:00:00');
        $readAt = new DateTimeImmutable('2026-03-13 13:00:00');

        return [
            'minimal' => [1, 10, 20, 'Hello', $now, null, null],
            'with_read_at_and_reply_to' => [2, 1, 2, 'Hi', $now, $readAt, 100],
        ];
    }
}
