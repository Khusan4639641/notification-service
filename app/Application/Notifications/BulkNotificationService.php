<?php

namespace App\Application\Notifications;

use App\Domain\Notifications\Enums\Status;
use App\Domain\Notifications\Models\Notification;
use App\Domain\Notifications\Models\NotificationBatch;
use App\Domain\Notifications\Models\Recipient;
use App\Infrastructure\Queue\NotificationQueue;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class BulkNotificationService
{
    public function __construct(
        private readonly IdempotencyStore $idempotencyStore,
        private readonly NotificationQueue $queue,
    ) {}

    public function start(BulkNotificationData $data): BulkNotificationResult
    {
        $recipients = array_values(array_unique(array_map('trim', $data->recipients)));
        $payloadHash = $this->payloadHash($data, $recipients);
        $idempotencyKey = $this->idempotencyKey($data->idempotencyKey);
        $ttl = (int) config('notifications.idempotency_ttl', 86400);

        if ($stored = $this->idempotencyStore->get($idempotencyKey)) {
            return $this->existingResult($data->idempotencyKey, $payloadHash, $stored);
        }

        $this->idempotencyStore->add($idempotencyKey, [
            'payload_hash' => $payloadHash,
        ], $ttl);

        try {
            $created = DB::transaction(function () use ($data, $recipients, $payloadHash): array {
                $batch = NotificationBatch::query()->create([
                    'channel' => $data->channel,
                    'message' => $data->message,
                    'priority' => $data->priority,
                    'idempotency_key' => $data->idempotencyKey,
                    'payload_hash' => $payloadHash,
                    'total_recipients' => count($recipients),
                ]);

                $notifications = new Collection;

                foreach ($recipients as $recipientIdentifier) {
                    $recipient = Recipient::query()->firstOrCreate([
                        'identifier' => $recipientIdentifier,
                    ]);

                    $notification = Notification::query()->create([
                        'notification_batch_id' => $batch->id,
                        'recipient_id' => $recipient->id,
                        'channel' => $data->channel,
                        'message' => $data->message,
                        'priority' => $data->priority,
                        'status' => Status::Queued,
                        'attempts' => 0,
                        'idempotency_hash' => $this->notificationHash($data->idempotencyKey, $recipientIdentifier),
                    ]);

                    $notification->statusHistories()->create([
                        'status' => Status::Queued,
                    ]);

                    $notifications->push($notification);
                }

                return [$batch, $notifications];
            });
        } catch (QueryException) {
            return $this->existingResult($data->idempotencyKey, $payloadHash, [
                'payload_hash' => $payloadHash,
            ]);
        }

        [$batch, $notifications] = $created;

        foreach ($notifications as $notification) {
            $this->queue->publish($notification->id, $notification->priority);
        }

        $this->idempotencyStore->put($idempotencyKey, [
            'payload_hash' => $payloadHash,
            'batch_id' => $batch->id,
        ], $ttl);

        return new BulkNotificationResult(
            batch: $batch->fresh('notifications.recipient'),
            notifications: $notifications->load('recipient', 'statusHistories'),
            duplicate: false,
        );
    }

    /**
     * @param  array<int, string>  $recipients
     */
    private function payloadHash(BulkNotificationData $data, array $recipients): string
    {
        $normalizedRecipients = $recipients;
        sort($normalizedRecipients);

        return hash('sha256', json_encode([
            'channel' => $data->channel->value,
            'message' => $data->message,
            'priority' => $data->priority->value,
            'recipients' => $normalizedRecipients,
        ], JSON_THROW_ON_ERROR));
    }

    private function notificationHash(string $idempotencyKey, string $recipientIdentifier): string
    {
        return hash('sha256', $idempotencyKey.'|'.$recipientIdentifier);
    }

    private function idempotencyKey(string $key): string
    {
        return 'notifications:bulk:'.$key;
    }

    /**
     * @param  array<string, mixed>  $stored
     */
    private function existingResult(string $requestIdempotencyKey, string $payloadHash, array $stored): BulkNotificationResult
    {
        if (($stored['payload_hash'] ?? null) !== $payloadHash) {
            throw new IdempotencyConflictException('The idempotency_key was already used with a different payload.');
        }

        $batch = isset($stored['batch_id'])
            ? NotificationBatch::query()->find($stored['batch_id'])
            : null;

        $batch ??= NotificationBatch::query()
            ->where('idempotency_key', $requestIdempotencyKey)
            ->first();

        if (! $batch) {
            throw new IdempotencyConflictException('The idempotency_key is currently being processed.');
        }

        return new BulkNotificationResult(
            batch: $batch->load('notifications.recipient'),
            notifications: $batch->notifications()->with('recipient', 'statusHistories')->get(),
            duplicate: true,
        );
    }
}
