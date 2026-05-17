<?php

namespace App\Infrastructure\Queue;

use App\Domain\Notifications\Enums\Priority;

class InMemoryNotificationQueue implements NotificationQueue
{
    /**
     * @var array<string, array<int, array<string, mixed>>>
     */
    private static array $messages = [
        'transactional' => [],
        'marketing' => [],
    ];

    public static function reset(): void
    {
        self::$messages = [
            'transactional' => [],
            'marketing' => [],
        ];
    }

    public function publish(int $notificationId, Priority $priority): void
    {
        self::$messages[$priority->value][] = [
            'notification_id' => $notificationId,
            'priority' => $priority->value,
            'published_at' => now()->toISOString(),
        ];
    }

    public function consume(Priority $priority, callable $handler, int $maxMessages = 1): int
    {
        $handled = 0;

        while ($handled < $maxMessages && ! empty(self::$messages[$priority->value])) {
            $payload = array_shift(self::$messages[$priority->value]);
            $handler($payload);
            $handled++;
        }

        return $handled;
    }

    public function size(?Priority $priority = null): int
    {
        if ($priority) {
            return count(self::$messages[$priority->value]);
        }

        return count(self::$messages[Priority::Transactional->value])
            + count(self::$messages[Priority::Marketing->value]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function messages(Priority $priority): array
    {
        return self::$messages[$priority->value];
    }
}
