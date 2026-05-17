<?php

namespace App\Infrastructure\Providers;

use App\Domain\Notifications\Enums\Status;
use App\Domain\Notifications\Models\Notification;

class EmailProviderMock implements NotificationProvider
{
    public function send(Notification $notification): ProviderSendResult
    {
        $behavior = MockProviderBehavior::next(
            channel: 'email',
            notification: $notification,
            default: (string) config('notifications.providers.email.default_behavior', 'sent'),
        );

        return $this->result($behavior, $notification);
    }

    private function result(string $behavior, Notification $notification): ProviderSendResult
    {
        return match ($behavior) {
            'temporary_failure' => throw new TemporaryProviderException('Temporary email gateway failure.'),
            'delivered' => new ProviderSendResult(Status::Delivered, $this->messageId($notification)),
            'dropped' => new ProviderSendResult(Status::Dropped, null, 'Email provider dropped the message.'),
            default => new ProviderSendResult(Status::Sent, $this->messageId($notification)),
        };
    }

    private function messageId(Notification $notification): string
    {
        return 'email-mock-'.$notification->id.'-'.$notification->attempts;
    }
}
