<?php

namespace App\Domain\Notifications\Models;

use App\Domain\Notifications\Enums\Channel;
use App\Domain\Notifications\Enums\Priority;
use App\Domain\Notifications\Enums\Status;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'notification_batch_id',
        'recipient_id',
        'channel',
        'message',
        'priority',
        'status',
        'attempts',
        'provider_message_id',
        'idempotency_hash',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'priority' => Priority::class,
            'status' => Status::class,
            'attempts' => 'integer',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(NotificationBatch::class, 'notification_batch_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Recipient::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(NotificationStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }
}
