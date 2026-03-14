<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\AttachmentType;
use App\Models\Message;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StoreMessageRequest extends FormRequest
{
    public const MAX_ATTACHMENTS = 10;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $fileRule = File::types(AttachmentType::allMimes())
            ->max(AttachmentType::maxFileSizeKb());

        return [
            'recipient_id' => ['required', 'integer', 'exists:users,id'],
            'body' => [
                'required_without:attachments',
                'nullable',
                'string',
                'max:1000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $hasAttachments = $this->hasFile('attachments') && count($this->file('attachments')) > 0;

                    if ($hasAttachments) {
                        return;
                    }

                    if (is_string($value) && trim($value) !== '') {
                        return;
                    }

                    $fail(__('validation.required', ['attribute' => 'message body']));
                },
            ],
            'reply_to_id' => [
                'nullable',
                'integer',
                'exists:messages,id',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $authId = $this->user()->id;
                    $recipientId = (int) $this->input('recipient_id');
                    $inConversation = Message::where('id', $value)
                        ->where(function ($q) use ($authId, $recipientId): void {
                            $q->where(fn ($q2) => $q2->where('sender_id', $authId)->where('recipient_id', $recipientId))
                                ->orWhere(fn ($q2) => $q2->where('sender_id', $recipientId)->where('recipient_id', $authId));
                        })
                        ->exists();

                    if (! $inConversation) {
                        $fail('The selected reply message is invalid.');
                    }
                },
            ],
            'attachments' => ['nullable', 'array', 'max:'.self::MAX_ATTACHMENTS],
            'attachments.*' => ['required', $fileRule],
        ];
    }

    public function messages(): array
    {
        return [
            'attachments.*.types' => 'Each attachment must be an image, audio, video, or document file.',
            'attachments.*.max' => 'Each attachment may not be greater than 100 MB.',
        ];
    }
}
