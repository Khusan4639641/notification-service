# Notification Service

Laravel 13 backend test assignment: a notification microservice for bulk SMS and email sending.

The service accepts bulk notification requests, stores one notification per recipient, publishes durable RabbitMQ messages, processes transactional notifications before marketing notifications, tracks every status change, retries temporary provider failures, and protects business-level exactly-once behavior with Redis idempotency plus database unique constraints.

## Architecture

- `app/Domain/Notifications`: enums and Eloquent models
- `app/Application/Notifications`: bulk creation, idempotency, status recording, processing
- `app/Infrastructure/Queue`: RabbitMQ queue adapter and in-memory test adapter
- `app/Infrastructure/Providers`: mock SMS and email providers
- `app/Http/Controllers/Api`: JSON API controllers

Infrastructure:

- PostgreSQL stores recipients, batches, notifications, and status history.
- Redis stores idempotency records for bulk requests.
- RabbitMQ stores persistent messages in durable queues:
  - `notifications.transactional`
  - `notifications.marketing`
- The worker command is `php artisan notifications:consume`.

## Docker Run

```bash
docker compose up -d --build
```

Default ports:

- app/API: `http://localhost:8081`
- PostgreSQL: `localhost:5433`
- Redis: `localhost:6380`
- RabbitMQ AMQP: `localhost:5673`
- RabbitMQ management: `http://localhost:15673`

RabbitMQ management credentials:

- username: `notification`
- password: `secret`

Forwarded ports are configurable with:

```bash
APP_FORWARD_PORT=8081
POSTGRES_FORWARD_PORT=5433
REDIS_FORWARD_PORT=6380
RABBITMQ_FORWARD_PORT=5673
RABBITMQ_MANAGEMENT_FORWARD_PORT=15673
```

Inside the Docker network, Laravel still uses service names and internal ports, for example `REDIS_HOST=redis` and `REDIS_PORT=6379`.

## Commands

Run migrations:

```bash
docker compose exec app php artisan migrate:fresh --seed
```

Run tests:

```bash
docker compose exec app php artisan test
```

Local tests use SQLite in memory, an in-memory queue, and an array idempotency store:

```bash
composer test
php artisan test
```

## API

OpenAPI: [`openapi.yaml`](openapi.yaml)

### Start Bulk Sending

`POST /api/notifications/bulk`

```bash
curl -X POST http://localhost:8081/api/notifications/bulk \
  -H "Content-Type: application/json" \
  -d '{
    "channel": "sms",
    "message": "Your verification code is 123456",
    "recipients": ["subscriber-1", "subscriber-2"],
    "priority": "transactional",
    "idempotency_key": "signup-codes-2026-05-17-001"
  }'
```

Response `202` queues the notifications. Reusing the same `idempotency_key` with the same payload returns `200` and the existing batch. Reusing it with a different payload returns `409`.

### Subscriber Notification History

`GET /api/subscribers/{recipient}/notifications`

`recipient` may be the recipient id or external identifier.

```bash
curl http://localhost:8081/api/subscribers/subscriber-1/notifications
```

### Notification Details

`GET /api/notifications/{notification}`

```bash
curl http://localhost:8081/api/notifications/1
```

## Request Fields

- `channel`: `sms` or `email`
- `message`: notification text
- `recipients`: array of subscriber identifiers
- `priority`: `transactional` or `marketing`
- `idempotency_key`: client-generated key for retry-safe bulk creation

Statuses:

- `queued`
- `sent`
- `delivered`
- `dropped`

## Idempotency

`idempotency_key` makes client retries safe. The service stores a Redis idempotency record and also enforces uniqueness in PostgreSQL:

- `notification_batches.idempotency_key` is unique.
- `notifications.idempotency_hash` is unique.
- Duplicate requests with the same key and same payload return the original result.
- Duplicate requests with the same key and different payload return `409`.

The worker also skips notifications that already reached a final status, so RabbitMQ redelivery does not produce duplicate provider sends at the business level.

## Priority Queues

Transactional messages are published to `notifications.transactional`. Marketing messages are published to `notifications.marketing`.

The worker always polls the transactional queue first. It only polls the marketing queue when there is no transactional message immediately available, so transactional notifications are processed ahead of marketing work.

## Retry Mechanism

Mock providers can return a temporary failure. On temporary failure:

- `attempts` is incremented.
- The notification remains `queued`.
- The notification is republished to RabbitMQ.
- After `NOTIFICATIONS_MAX_ATTEMPTS`, the notification becomes `dropped`.

Successful provider responses move the notification to `sent`, `delivered`, or `dropped`, and every status change is written to `notification_status_histories`.

## Mock Providers

The project uses mock providers:

- `SmsProviderMock`
- `EmailProviderMock`

Default behavior is configured with:

```bash
SMS_PROVIDER_BEHAVIOR=sent
EMAIL_PROVIDER_BEHAVIOR=sent
```

Supported behaviors:

- `sent`
- `delivered`
- `dropped`
- `temporary_failure`

Tests control behavior with `MockProviderBehavior::fake()`.
