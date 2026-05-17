<?php

namespace App\Infrastructure\Providers;

use App\Domain\Notifications\Enums\Status;

final readonly class ProviderSendResult
{
    public function __construct(
        public Status $status,
        public ?string $providerMessageId = null,
        public ?string $error = null,
    ) {}
}
