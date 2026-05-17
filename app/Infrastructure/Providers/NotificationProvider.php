<?php

namespace App\Infrastructure\Providers;

use App\Domain\Notifications\Models\Notification;

interface NotificationProvider
{
    public function send(Notification $notification): ProviderSendResult;
}
