<?php

namespace App\Infrastructure\Providers;

use App\Domain\Notifications\Enums\Status;
use App\Domain\Notifications\Models\Notification;

class SmsProviderMock implements NotificationProvider
{
    public function send(Notification $notification): ProviderSendResult
    {
        $behavior = MockProviderBehavior::next(
            channel: 'sms',
            notification: $notification,
            default: (string) config('notifications.providers.sms.default_behavior', 'sent'),
        );

        return $this->result($behavior, $notification);
    }

    private function result(string $behavior, Notification $notification): ProviderSendResult
    {
        return match ($behavior) {
            'temporary_failure' => throw new TemporaryProviderException('Temporary SMS gateway failure.'),
            'delivered' => new ProviderSendResult(Status::Delivered, $this->messageId($notification)),
            'dropped' => new ProviderSendResult(Status::Dropped, null, 'SMS provider dropped the message.'),
            default => new ProviderSendResult(Status::Sent, $this->messageId($notification)),
        };
    }

    private function messageId(Notification $notification): string
    {
        return 'sms-mock-'.$notification->id.'-'.$notification->attempts;
    }
}
