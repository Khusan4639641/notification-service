<?php

namespace App\Application\Notifications;

use App\Domain\Notifications\Enums\Status;
use App\Domain\Notifications\Models\Notification;

class NotificationStatusRecorder
{
    public function record(
        Notification $notification,
        Status $status,
        ?string $providerMessageId = null,
        ?string $error = null,
    ): void {
        $notification->forceFill([
            'status' => $status,
            'provider_message_id' => $providerMessageId ?? $notification->provider_message_id,
            'last_error' => $error,
        ])->save();

        $notification->statusHistories()->create([
            'status' => $status,
            'provider_message_id' => $providerMessageId,
            'error' => $error,
        ]);
    }
}
