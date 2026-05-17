<?php

namespace App\Http\Controllers\Api;

use App\Domain\Notifications\Models\Notification;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function show(Notification $notification): JsonResponse
    {
        $notification->load('recipient', 'batch', 'statusHistories');

        return response()->json([
            'data' => [
                'id' => $notification->id,
                'batch_id' => $notification->notification_batch_id,
                'recipient' => [
                    'id' => $notification->recipient?->id,
                    'identifier' => $notification->recipient?->identifier,
                ],
                'channel' => $notification->channel->value,
                'message' => $notification->message,
                'priority' => $notification->priority->value,
                'status' => $notification->status->value,
                'attempts' => $notification->attempts,
                'provider_message_id' => $notification->provider_message_id,
                'last_error' => $notification->last_error,
                'history' => $notification->statusHistories->map(fn ($history): array => [
                    'status' => $history->status->value,
                    'provider_message_id' => $history->provider_message_id,
                    'error' => $history->error,
                    'created_at' => $history->created_at?->toISOString(),
                ])->values(),
            ],
        ]);
    }
}
