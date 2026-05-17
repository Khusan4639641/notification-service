<?php

namespace App\Application\Notifications;

use Illuminate\Support\Facades\Cache;

class RedisIdempotencyStore implements IdempotencyStore
{
    public function add(string $key, array $value, int $ttlSeconds): bool
    {
        return Cache::store('redis')->add($key, $value, $ttlSeconds);
    }

    public function get(string $key): ?array
    {
        $value = Cache::store('redis')->get($key);

        return is_array($value) ? $value : null;
    }

    public function put(string $key, array $value, int $ttlSeconds): void
    {
        Cache::store('redis')->put($key, $value, $ttlSeconds);
    }
}
