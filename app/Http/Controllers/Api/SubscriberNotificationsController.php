<?php

namespace App\Http\Controllers\Api;

use App\Domain\Notifications\Models\Recipient;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class SubscriberNotificationsController extends Controller
{
    public function index(string $recipient): JsonResponse
    {
        $model = Recipient::query()
            ->where('id', $recipient)
            ->orWhere('identifier', $recipient)
            ->with(['notifications' => fn ($query) => $query->with('statusHistories')->latest()])
            ->firstOrFail();

        return response()->json([
            'data' => [
                'recipient' => [
                    'id' => $model->id,
                    'identifier' => $model->identifier,
                ],
                'notifications' => $model->notifications->map(fn ($notification): array => [
                    'id' => $notification->id,
                    'batch_id' => $notification->notification_batch_id,
                    'channel' => $notification->channel->value,
                    'message' => $notification->message,
                    'priority' => $notification->priority->value,
                    'status' => $notification->status->value,
                    'attempts' => $notification->attempts,
                    'provider_message_id' => $notification->provider_message_id,
                    'last_error' => $notification->last_error,
                    'created_at' => $notification->created_at?->toISOString(),
                    'history' => $notification->statusHistories->map(fn ($history): array => [
                        'status' => $history->status->value,
                        'provider_message_id' => $history->provider_message_id,
                        'error' => $history->error,
                        'created_at' => $history->created_at?->toISOString(),
                    ])->values(),
                ])->values(),
            ],
        ]);
    }
}
