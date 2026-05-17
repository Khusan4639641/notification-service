<?php

namespace App\Console\Commands;

use App\Application\Notifications\NotificationProcessor;
use App\Domain\Notifications\Enums\Priority;
use App\Infrastructure\Queue\NotificationQueue;
use Illuminate\Console\Command;

class ConsumeNotificationsCommand extends Command
{
    protected $signature = 'notifications:consume
        {--once : Run a single polling pass and stop}
        {--limit=0 : Stop after this many messages; zero means no limit}
        {--sleep=1 : Seconds to sleep when no messages are available}';

    protected $description = 'Consume notification messages, always checking transactional before marketing.';

    public function handle(NotificationQueue $queue, NotificationProcessor $processor): int
    {
        $limit = (int) $this->option('limit');
        $processed = 0;

        do {
            $handled = $queue->consume(Priority::Transactional, function (array $payload) use ($processor): void {
                $processor->process((int) $payload['notification_id']);
            });

            if ($handled === 0) {
                $handled = $queue->consume(Priority::Marketing, function (array $payload) use ($processor): void {
                    $processor->process((int) $payload['notification_id']);
                });
            }

            $processed += $handled;

            if ($this->option('once')) {
                break;
            }

            if ($limit > 0 && $processed >= $limit) {
                break;
            }

            if ($limit > 0 && $handled === 0) {
                break;
            }

            if ($handled === 0) {
                sleep((int) $this->option('sleep'));
            }
        } while (true);

        $this->info("Processed {$processed} notification message(s).");

        return self::SUCCESS;
    }
}
