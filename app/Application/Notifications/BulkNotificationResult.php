<?php

namespace App\Application\Notifications;

use App\Domain\Notifications\Models\Notification;
use App\Domain\Notifications\Models\NotificationBatch;
use Illuminate\Database\Eloquent\Collection;

final readonly class BulkNotificationResult
{
    /**
     * @param  Collection<int, Notification>  $notifications
     */
    public function __construct(
        public NotificationBatch $batch,
        public Collection $notifications,
        public bool $duplicate,
    ) {}
}
