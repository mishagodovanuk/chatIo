<?php

declare(strict_types=1);

namespace Tests\DataProviders;

use App\Enums\AttachmentType;

final class AttachmentTypeDataProvider
{
    /**
     * @return array<string, array{string, AttachmentType}>
     */
    public static function fromMimeProvider(): array
    {
        return [
            'image/png' => ['image/png', AttachmentType::Image],
            'image/jpeg' => ['image/jpeg', AttachmentType::Image],
            'image/gif' => ['image/gif', AttachmentType::Image],
            'audio/mpeg' => ['audio/mpeg', AttachmentType::Audio],
            'audio/ogg' => ['audio/ogg', AttachmentType::Audio],
            'video/mp4' => ['video/mp4', AttachmentType::Video],
            'video/webm' => ['video/webm', AttachmentType::Video],
            'application/pdf' => ['application/pdf', AttachmentType::File],
            'text/plain' => ['text/plain', AttachmentType::File],
        ];
    }

    /**
     * @return array<string, array{AttachmentType}>
     */
    public static function typesWithAllowedMimesProvider(): array
    {
        return [
            'Image' => [AttachmentType::Image],
            'Audio' => [AttachmentType::Audio],
            'Video' => [AttachmentType::Video],
            'File' => [AttachmentType::File],
        ];
    }
}
