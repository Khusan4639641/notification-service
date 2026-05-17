<?php

namespace App\Http\Controllers\Api;

use App\Application\Notifications\BulkNotificationResult;
use App\Application\Notifications\BulkNotificationService;
use App\Application\Notifications\IdempotencyConflictException;
use App\Domain\Notifications\Models\Notification;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkNotificationRequest;
use Illuminate\Http\JsonResponse;

class NotificationBulkController extends Controller
{
    public function store(BulkNotificationRequest $request, BulkNotificationService $service): JsonResponse
    {
        try {
            $result = $service->start($request->toData());
        } catch (IdempotencyConflictException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 409);
        }

        return response()->json([
            'data' => $this->result($result),
        ], $result->duplicate ? 200 : 202);
    }

    /**
     * @return array<string, mixed>
     */
    private function result(BulkNotificationResult $result): array
    {
        return [
            'duplicate' => $result->duplicate,
            'batch' => [
                'id' => $result->batch->id,
                'idempotency_key' => $result->batch->idempotency_key,
                'channel' => $result->batch->channel->value,
                'priority' => $result->batch->priority->value,
                'total_recipients' => $result->batch->total_recipients,
                'created_at' => $result->batch->created_at?->toISOString(),
            ],
            'notifications' => $result->notifications
                ->map(fn (Notification $notification): array => $this->notification($notification))
                ->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function notification(Notification $notification): array
    {
        return [
            'id' => $notification->id,
            'recipient' => [
                'id' => $notification->recipient?->id,
                'identifier' => $notification->recipient?->identifier,
            ],
            'channel' => $notification->channel->value,
            'priority' => $notification->priority->value,
            'status' => $notification->status->value,
            'attempts' => $notification->attempts,
        ];
    }
}
