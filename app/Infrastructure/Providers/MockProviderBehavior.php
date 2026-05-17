<?php

namespace App\Infrastructure\Providers;

use App\Domain\Notifications\Models\Notification;

class MockProviderBehavior
{
    /**
     * @var array<string, array<int, string>>
     */
    private static array $sequences = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    private static array $calls = [];

    /**
     * @param  array<string, string|array<int, string>>  $sequences
     */
    public static function fake(array $sequences): void
    {
        self::$sequences = [];
        self::$calls = [];

        foreach ($sequences as $key => $sequence) {
            self::$sequences[$key] = is_array($sequence) ? array_values($sequence) : [$sequence];
        }
    }

    public static function reset(): void
    {
        self::$sequences = [];
        self::$calls = [];
    }

    public static function next(string $channel, Notification $notification, string $default): string
    {
        self::$calls[] = [
            'channel' => $channel,
            'notification_id' => $notification->id,
            'recipient' => $notification->recipient?->identifier,
            'priority' => $notification->priority->value,
            'attempt' => $notification->attempts,
        ];

        foreach (self::keys($channel, $notification) as $key) {
            if (! empty(self::$sequences[$key])) {
                $behavior = array_shift(self::$sequences[$key]);

                if (self::$sequences[$key] === []) {
                    unset(self::$sequences[$key]);
                }

                return $behavior;
            }
        }

        return $default;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function calls(): array
    {
        return self::$calls;
    }

    /**
     * @return array<int, string>
     */
    private static function keys(string $channel, Notification $notification): array
    {
        return [
            $channel.':'.$notification->recipient?->identifier,
            $channel.':'.$notification->id,
            $channel.':*',
            '*',
        ];
    }
}
