<?php

use App\Domain\Notifications\Enums\Priority;

return [
    'queue_driver' => env('NOTIFICATIONS_QUEUE_DRIVER', 'rabbitmq'),
    'idempotency_driver' => env('NOTIFICATIONS_IDEMPOTENCY_DRIVER', 'redis'),
    'idempotency_ttl' => (int) env('NOTIFICATIONS_IDEMPOTENCY_TTL', 86400),
    'max_attempts' => (int) env('NOTIFICATIONS_MAX_ATTEMPTS', 3),

    'rabbitmq' => [
        'host' => env('RABBITMQ_HOST', '127.0.0.1'),
        'port' => (int) env('RABBITMQ_PORT', 5672),
        'user' => env('RABBITMQ_USER', 'guest'),
        'password' => env('RABBITMQ_PASSWORD', 'guest'),
        'vhost' => env('RABBITMQ_VHOST', '/'),
        'queues' => [
            Priority::Transactional->value => env('RABBITMQ_TRANSACTIONAL_QUEUE', 'notifications.transactional'),
            Priority::Marketing->value => env('RABBITMQ_MARKETING_QUEUE', 'notifications.marketing'),
        ],
    ],

    'providers' => [
        'sms' => [
            'default_behavior' => env('SMS_PROVIDER_BEHAVIOR', 'sent'),
        ],
        'email' => [
            'default_behavior' => env('EMAIL_PROVIDER_BEHAVIOR', 'sent'),
        ],
    ],
];
