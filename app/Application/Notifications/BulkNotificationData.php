<?php

namespace App\Application\Notifications;

use App\Domain\Notifications\Enums\Channel;
use App\Domain\Notifications\Enums\Priority;

final readonly class BulkNotificationData
{
    /**
     * @param  array<int, string>  $recipients
     */
    public function __construct(
        public Channel $channel,
        public string $message,
        public array $recipients,
        public Priority $priority,
        public string $idempotencyKey,
    ) {}
}
