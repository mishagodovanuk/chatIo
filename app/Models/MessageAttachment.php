<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AttachmentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MessageAttachment extends Model
{
    protected $table = 'message_attachments';

    protected $fillable = [
        'message_id',
        'type',
        'path',
        'original_name',
        'mime_type',
        'size',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'type' => AttachmentType::class,
            'meta' => 'array',
            'size' => 'integer',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function getUrlAttribute(): string
    {
        return $this->getUrl();
    }

    public function getUrl(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'url' => $this->getUrl(),
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size' => $this->size,
            'meta' => $this->meta,
        ];
    }
}
