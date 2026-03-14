<?php

declare(strict_types=1);

namespace App\Enums;

enum AttachmentType: string
{
    case Image = 'image';
    case Audio = 'audio';
    case Video = 'video';
    case File = 'file';

    /**
     * MIME types allowed for this attachment type.
     *
     * @return list<string>
     */
    public function allowedMimes(): array
    {
        return match ($this) {
            self::Image => ['image/jpeg', 'image/jpg', 'image/pjpeg', 'image/png', 'image/gif', 'image/webp'],
            self::Audio => ['audio/mpeg', 'audio/mp3', 'audio/ogg', 'audio/wav', 'audio/webm', 'audio/x-m4a', 'audio/mp4'],
            self::Video => ['video/mp4', 'video/webm'],
            self::File => [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.ms-excel',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'text/plain',
                'text/csv',
                'application/zip',
                'application/x-rar-compressed',
            ],
        };
    }

    /**
     * Max file size in KB for this type.
     */
    public function maxSizeKb(): int
    {
        return match ($this) {
            self::Image => 10_240,   // 10 MB
            self::Audio => 25_600,   // 25 MB
            self::Video => 102_400,  // 100 MB
            self::File => 25_600,    // 25 MB
        };
    }

    /**
     * Infer attachment type from MIME type.
     */
    public static function fromMime(string $mime): self
    {
        if (str_starts_with($mime, 'image/')) {
            return self::Image;
        }

        if (str_starts_with($mime, 'audio/')) {
            return self::Audio;
        }

        if (str_starts_with($mime, 'video/')) {
            return self::Video;
        }

        if (str_starts_with($mime, 'application/') || str_starts_with($mime, 'text/')) {
            return self::File;
        }

        return self::File;
    }

    /**
     * All MIME types allowed for any attachment (for validation).
     *
     * @return list<string>
     */
    public static function allMimes(): array
    {
        $mimes = [];

        foreach (self::cases() as $case) {
            $mimes = array_merge($mimes, $case->allowedMimes());
        }

        return array_values(array_unique($mimes));
    }

    /**
     * Maximum allowed file size in KB across all types (for validation).
     */
    public static function maxFileSizeKb(): int
    {
        return max(array_map(fn (self $case) => $case->maxSizeKb(), self::cases()));
    }
}
