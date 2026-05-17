<?php

namespace App\Infrastructure\Queue;

use App\Domain\Notifications\Enums\Priority;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

class RabbitMqNotificationQueue implements NotificationQueue
{
    private ?AMQPStreamConnection $connection = null;

    private ?AMQPChannel $channel = null;

    public function publish(int $notificationId, Priority $priority): void
    {
        $payload = json_encode([
            'notification_id' => $notificationId,
            'priority' => $priority->value,
        ], JSON_THROW_ON_ERROR);

        $message = new AMQPMessage($payload, [
            'content_type' => 'application/json',
            'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
        ]);

        $this->channel()->basic_publish($message, '', $this->queueName($priority));
    }

    public function consume(Priority $priority, callable $handler, int $maxMessages = 1): int
    {
        $handled = 0;
        $channel = $this->channel();
        $queue = $this->queueName($priority);

        while ($handled < $maxMessages) {
            $message = $channel->basic_get($queue, false);

            if (! $message instanceof AMQPMessage) {
                break;
            }

            try {
                $payload = json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR);
                $handler($payload);
                $channel->basic_ack($message->getDeliveryTag());
                $handled++;
            } catch (Throwable $exception) {
                $channel->basic_nack($message->getDeliveryTag(), false, true);

                throw $exception;
            }
        }

        return $handled;
    }

    public function __destruct()
    {
        $this->channel?->close();
        $this->connection?->close();
    }

    private function channel(): AMQPChannel
    {
        if ($this->channel) {
            return $this->channel;
        }

        $this->connection = new AMQPStreamConnection(
            (string) config('notifications.rabbitmq.host'),
            (int) config('notifications.rabbitmq.port'),
            (string) config('notifications.rabbitmq.user'),
            (string) config('notifications.rabbitmq.password'),
            (string) config('notifications.rabbitmq.vhost', '/'),
        );

        $this->channel = $this->connection->channel();
        $this->declareQueue(Priority::Transactional);
        $this->declareQueue(Priority::Marketing);

        return $this->channel;
    }

    private function declareQueue(Priority $priority): void
    {
        $this->channel?->queue_declare(
            queue: $this->queueName($priority),
            passive: false,
            durable: true,
            exclusive: false,
            auto_delete: false,
        );
    }

    private function queueName(Priority $priority): string
    {
        return (string) config('notifications.rabbitmq.queues.'.$priority->value);
    }
}
