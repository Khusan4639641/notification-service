<?php

namespace App\Infrastructure\Providers;

use App\Domain\Notifications\Enums\Channel;
use InvalidArgumentException;

class NotificationProviderFactory
{
    public function __construct(
        private readonly SmsProviderMock $smsProvider,
        private readonly EmailProviderMock $emailProvider,
    ) {}

    public function for(Channel $channel): NotificationProvider
    {
        return match ($channel) {
            Channel::Sms => $this->smsProvider,
            Channel::Email => $this->emailProvider,
            default => throw new InvalidArgumentException('Unsupported notification channel.'),
        };
    }
}
