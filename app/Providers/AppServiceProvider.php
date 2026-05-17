<?php

namespace App\Providers;

use App\Application\Notifications\ArrayIdempotencyStore;
use App\Application\Notifications\IdempotencyStore;
use App\Application\Notifications\RedisIdempotencyStore;
use App\Infrastructure\Queue\InMemoryNotificationQueue;
use App\Infrastructure\Queue\NotificationQueue;
use App\Infrastructure\Queue\RabbitMqNotificationQueue;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(NotificationQueue::class, function () {
            return config('notifications.queue_driver') === 'memory'
                ? new InMemoryNotificationQueue
                : new RabbitMqNotificationQueue;
        });

        $this->app->singleton(IdempotencyStore::class, function () {
            return config('notifications.idempotency_driver') === 'array'
                ? new ArrayIdempotencyStore
                : new RedisIdempotencyStore;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
