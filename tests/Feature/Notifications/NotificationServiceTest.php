<?php

namespace Tests\Feature\Notifications;

use App\Application\Notifications\ArrayIdempotencyStore;
use App\Domain\Notifications\Enums\Priority;
use App\Domain\Notifications\Models\Notification;
use App\Infrastructure\Providers\MockProviderBehavior;
use App\Infrastructure\Queue\InMemoryNotificationQueue;
use App\Infrastructure\Queue\NotificationQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ArrayIdempotencyStore::reset();
        InMemoryNotificationQueue::reset();
        MockProviderBehavior::reset();
    }

    public function test_bulk_notification_request_creates_records_and_publishes_to_queue(): void
    {
        $response = $this->postJson('/api/notifications/bulk', $this->payload([
            'recipients' => ['subscriber-1', 'subscriber-2'],
            'priority' => 'marketing',
        ]));

        $response
            ->assertStatus(202)
            ->assertJsonPath('data.duplicate', false)
            ->assertJsonCount(2, 'data.notifications');

        $this->assertDatabaseCount('recipients', 2);
        $this->assertDatabaseCount('notification_batches', 1);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseCount('notification_status_histories', 2);
        $this->assertDatabaseHas('notifications', [
            'channel' => 'sms',
            'priority' => 'marketing',
            'status' => 'queued',
        ]);

        $queue = app(NotificationQueue::class);

        $this->assertInstanceOf(InMemoryNotificationQueue::class, $queue);
        $this->assertSame(2, $queue->size(Priority::Marketing));
    }

    public function test_worker_consumes_message_calls_provider_and_changes_status_history(): void
    {
        MockProviderBehavior::fake([
            'sms:subscriber-1' => 'delivered',
        ]);

        $this->postJson('/api/notifications/bulk', $this->payload([
            'recipients' => ['subscriber-1'],
            'priority' => 'transactional',
        ]))->assertStatus(202);

        $this->artisan('notifications:consume', ['--once' => true])->assertExitCode(0);

        $notification = Notification::query()->with('statusHistories')->firstOrFail();

        $this->assertSame('delivered', $notification->status->value);
        $this->assertSame(1, $notification->attempts);
        $this->assertNotNull($notification->provider_message_id);
        $this->assertSame(['queued', 'sent', 'delivered'], $notification->statusHistories->pluck('status')->map->value->all());
        $this->assertCount(1, MockProviderBehavior::calls());
    }

    public function test_duplicate_idempotency_key_does_not_create_or_send_duplicate_notifications(): void
    {
        $payload = $this->payload([
            'recipients' => ['subscriber-1'],
            'idempotency_key' => 'same-key',
        ]);

        $this->postJson('/api/notifications/bulk', $payload)->assertStatus(202);

        $this->postJson('/api/notifications/bulk', $payload)
            ->assertStatus(200)
            ->assertJsonPath('data.duplicate', true);

        $this->assertDatabaseCount('notification_batches', 1);
        $this->assertDatabaseCount('notifications', 1);

        $this->artisan('notifications:consume', ['--once' => true])->assertExitCode(0);

        $this->assertCount(1, MockProviderBehavior::calls());
        $this->assertSame(1, Notification::query()->firstOrFail()->attempts);
    }

    public function test_idempotency_key_with_different_payload_returns_conflict(): void
    {
        $this->postJson('/api/notifications/bulk', $this->payload([
            'idempotency_key' => 'conflicting-key',
            'message' => 'First message',
        ]))->assertStatus(202);

        $this->postJson('/api/notifications/bulk', $this->payload([
            'idempotency_key' => 'conflicting-key',
            'message' => 'Different message',
        ]))->assertStatus(409);

        $this->assertDatabaseCount('notification_batches', 1);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_transactional_messages_are_processed_before_marketing_messages(): void
    {
        $this->postJson('/api/notifications/bulk', $this->payload([
            'recipients' => ['marketing-subscriber'],
            'priority' => 'marketing',
            'idempotency_key' => 'marketing-key',
        ]))->assertStatus(202);

        $this->postJson('/api/notifications/bulk', $this->payload([
            'recipients' => ['transactional-subscriber'],
            'priority' => 'transactional',
            'idempotency_key' => 'transactional-key',
        ]))->assertStatus(202);

        $this->artisan('notifications:consume', ['--limit' => 2])->assertExitCode(0);

        $this->assertSame(
            ['transactional', 'marketing'],
            array_column(MockProviderBehavior::calls(), 'priority'),
        );
    }

    public function test_temporary_provider_failure_is_retried_and_then_sent(): void
    {
        MockProviderBehavior::fake([
            'sms:retry-subscriber' => ['temporary_failure', 'sent'],
        ]);

        $this->postJson('/api/notifications/bulk', $this->payload([
            'recipients' => ['retry-subscriber'],
            'priority' => 'transactional',
        ]))->assertStatus(202);

        $this->artisan('notifications:consume', ['--once' => true])->assertExitCode(0);

        $notification = Notification::query()->firstOrFail();

        $this->assertSame('queued', $notification->status->value);
        $this->assertSame(1, $notification->attempts);
        $this->assertNotNull($notification->last_error);
        $this->assertSame(1, app(NotificationQueue::class)->size(Priority::Transactional));

        $this->artisan('notifications:consume', ['--once' => true])->assertExitCode(0);

        $notification->refresh();

        $this->assertSame('sent', $notification->status->value);
        $this->assertSame(2, $notification->attempts);
        $this->assertCount(2, MockProviderBehavior::calls());
    }

    public function test_subscriber_and_notification_endpoints_return_status_history(): void
    {
        MockProviderBehavior::fake([
            'email:subscriber-1' => 'dropped',
        ]);

        $this->postJson('/api/notifications/bulk', $this->payload([
            'channel' => 'email',
            'recipients' => ['subscriber-1'],
            'priority' => 'transactional',
        ]))->assertStatus(202);

        $this->artisan('notifications:consume', ['--once' => true])->assertExitCode(0);

        $notification = Notification::query()->firstOrFail();

        $this->getJson('/api/subscribers/subscriber-1/notifications')
            ->assertOk()
            ->assertJsonPath('data.recipient.identifier', 'subscriber-1')
            ->assertJsonPath('data.notifications.0.status', 'dropped')
            ->assertJsonPath('data.notifications.0.history.0.status', 'queued')
            ->assertJsonPath('data.notifications.0.history.1.status', 'dropped');

        $this->getJson('/api/notifications/'.$notification->id)
            ->assertOk()
            ->assertJsonPath('data.status', 'dropped')
            ->assertJsonPath('data.history.1.status', 'dropped');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'channel' => 'sms',
            'message' => 'Your notification text',
            'recipients' => ['subscriber-1'],
            'priority' => 'transactional',
            'idempotency_key' => 'bulk-key-'.str_replace('.', '-', uniqid('', true)),
        ], $overrides);
    }
}
