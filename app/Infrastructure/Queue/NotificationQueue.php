<?php

namespace App\Infrastructure\Queue;

use App\Domain\Notifications\Enums\Priority;

interface NotificationQueue
{
    public function publish(int $notificationId, Priority $priority): void;

    /**
     * @param  callable(array<string, mixed>): void  $handler
     */
    public function consume(Priority $priority, callable $handler, int $maxMessages = 1): int;
}
