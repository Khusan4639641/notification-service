<?php

namespace App\Application\Notifications;

use App\Domain\Notifications\Enums\Status;
use App\Domain\Notifications\Models\Notification;
use App\Infrastructure\Providers\NotificationProviderFactory;
use App\Infrastructure\Providers\TemporaryProviderException;
use App\Infrastructure\Queue\NotificationQueue;
use Illuminate\Support\Facades\DB;
use Throwable;

class NotificationProcessor
{
    public function __construct(
        private readonly NotificationProviderFactory $providerFactory,
        private readonly NotificationStatusRecorder $statusRecorder,
        private readonly NotificationQueue $queue,
    ) {}

    public function process(int $notificationId): void
    {
        $retryNotification = null;

        DB::transaction(function () use ($notificationId, &$retryNotification): void {
            $notification = Notification::query()
                ->with('recipient')
                ->lockForUpdate()
                ->find($notificationId);

            if (! $notification || $notification->status->isTerminal()) {
                return;
            }

            $notification->forceFill([
                'attempts' => $notification->attempts + 1,
            ])->save();

            try {
                $result = $this->providerFactory
                    ->for($notification->channel)
                    ->send($notification);
            } catch (TemporaryProviderException $exception) {
                $retryNotification = $this->handleTemporaryFailure($notification, $exception);

                return;
            }

            if ($result->status === Status::Delivered) {
                $this->statusRecorder->record($notification, Status::Sent, $result->providerMessageId);
                $this->statusRecorder->record($notification->fresh(), Status::Delivered, $result->providerMessageId);

                return;
            }

            $this->statusRecorder->record(
                notification: $notification,
                status: $result->status,
                providerMessageId: $result->providerMessageId,
                error: $result->error,
            );
        });

        if ($retryNotification instanceof Notification) {
            $this->queue->publish($retryNotification->id, $retryNotification->priority);
        }
    }

    private function handleTemporaryFailure(Notification $notification, Throwable $exception): ?Notification
    {
        $maxAttempts = (int) config('notifications.max_attempts', 3);

        if ($notification->attempts >= $maxAttempts) {
            $this->statusRecorder->record(
                notification: $notification,
                status: Status::Dropped,
                error: $exception->getMessage(),
            );

            return null;
        }

        $notification->forceFill([
            'last_error' => $exception->getMessage(),
        ])->save();

        return $notification;
    }
}
