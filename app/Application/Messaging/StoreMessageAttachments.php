<?php

declare(strict_types=1);

namespace App\Application\Messaging;

use App\Enums\AttachmentType;
use App\Models\MessageAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class StoreMessageAttachments
{
    /**
     * Store uploaded files as message attachments.
     *
     * @param  array<UploadedFile>  $files
     * @return array<array{id: int, type: string, url: string, original_name: string, mime_type: string, size: int, meta: ?array}>
     */
    public function execute(int $messageId, array $files): array
    {
        if ($files === []) {
            return [];
        }

        $basePath = 'attachments/'.$messageId;
        $stored = [];

        foreach ($files as $file) {
            $type = AttachmentType::fromMime($file->getMimeType());
            $extension = $file->getClientOriginalExtension() ?: $this->guessExtension($file->getMimeType());
            $filename = Str::uuid().'.'.$extension;
            $path = $file->storeAs($basePath, $filename, 'public');

            $meta = null;

            if ($type === AttachmentType::Image && $path) {
                $meta = $this->imageDimensions($file);
            }

            $attachment = MessageAttachment::create([
                'message_id' => $messageId,
                'type' => $type,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'meta' => $meta,
            ]);

            $stored[] = $attachment->toArray();
        }

        return $stored;
    }

    private function guessExtension(string $mime): string
    {
        return match (true) {
            str_starts_with($mime, 'image/jpeg'), str_starts_with($mime, 'image/jpg'), str_starts_with($mime, 'image/pjpeg') => 'jpg',
            str_starts_with($mime, 'image/png') => 'png',
            str_starts_with($mime, 'image/gif') => 'gif',
            str_starts_with($mime, 'image/webp') => 'webp',
            str_starts_with($mime, 'audio/mpeg'), str_starts_with($mime, 'audio/mp3') => 'mp3',
            str_starts_with($mime, 'audio/ogg') => 'ogg',
            str_starts_with($mime, 'audio/wav') => 'wav',
            str_starts_with($mime, 'audio/webm') => 'weba',
            str_starts_with($mime, 'video/mp4') => 'mp4',
            str_starts_with($mime, 'video/webm') => 'webm',
            str_starts_with($mime, 'application/pdf') => 'pdf',
            str_starts_with($mime, 'application/msword') => 'doc',
            str_starts_with($mime, 'application/vnd.openxmlformats-officedocument.wordprocessingml') => 'docx',
            str_starts_with($mime, 'application/vnd.ms-excel') => 'xls',
            str_starts_with($mime, 'application/vnd.openxmlformats-officedocument.spreadsheetml') => 'xlsx',
            str_starts_with($mime, 'text/plain') => 'txt',
            str_starts_with($mime, 'text/csv') => 'csv',
            str_starts_with($mime, 'application/zip') => 'zip',
            str_starts_with($mime, 'application/x-rar') => 'rar',
            default => 'bin',
        };
    }

    private function imageDimensions(UploadedFile $file): ?array
    {
        try {
            $info = @getimagesize($file->getRealPath());
            if ($info !== false && isset($info[0], $info[1])) {
                return ['width' => $info[0], 'height' => $info[1]];
            }
        } catch (\Throwable) {
        }

        return null;
    }
}
