<?php

namespace App\Http\Requests;

use App\Application\Notifications\BulkNotificationData;
use App\Domain\Notifications\Enums\Channel;
use App\Domain\Notifications\Enums\Priority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'channel' => ['required', 'string', Rule::in(Channel::values())],
            'message' => ['required', 'string', 'max:10000'],
            'recipients' => ['required', 'array', 'min:1', 'max:1000'],
            'recipients.*' => ['required', 'string', 'max:255', 'distinct'],
            'priority' => ['required', 'string', Rule::in(Priority::values())],
            'idempotency_key' => ['required', 'string', 'max:255'],
        ];
    }

    public function toData(): BulkNotificationData
    {
        /** @var array<int, string> $recipients */
        $recipients = $this->validated('recipients');

        return new BulkNotificationData(
            channel: Channel::from($this->validated('channel')),
            message: $this->validated('message'),
            recipients: $recipients,
            priority: Priority::from($this->validated('priority')),
            idempotencyKey: $this->validated('idempotency_key'),
        );
    }
}
