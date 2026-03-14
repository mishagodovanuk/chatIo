<?php

declare(strict_types=1);

namespace Tests\DataProviders;

final class SendMessageValidationDataProvider
{
    /**
     * Invalid payloads for store message validation.
     * Payload is merged with recipient_id in test when key is 'body'.
     *
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function validationErrorsProvider(): array
    {
        return [
            'missing recipient_id' => [[], 'recipient_id'],
            'empty body when no attachments' => [['body' => ''], 'body'],
        ];
    }
}
