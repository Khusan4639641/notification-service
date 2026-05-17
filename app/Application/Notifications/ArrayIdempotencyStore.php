<?php

namespace App\Application\Notifications;

class ArrayIdempotencyStore implements IdempotencyStore
{
    /**
     * @var array<string, array{expires_at: int, value: array<string, mixed>}>
     */
    private static array $items = [];

    public static function reset(): void
    {
        self::$items = [];
    }

    public function add(string $key, array $value, int $ttlSeconds): bool
    {
        if ($this->get($key) !== null) {
            return false;
        }

        $this->put($key, $value, $ttlSeconds);

        return true;
    }

    public function get(string $key): ?array
    {
        if (! isset(self::$items[$key])) {
            return null;
        }

        if (self::$items[$key]['expires_at'] < time()) {
            unset(self::$items[$key]);

            return null;
        }

        return self::$items[$key]['value'];
    }

    public function put(string $key, array $value, int $ttlSeconds): void
    {
        self::$items[$key] = [
            'expires_at' => time() + $ttlSeconds,
            'value' => $value,
        ];
    }
}
