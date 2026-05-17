<?php

namespace App\Domain\Notifications\Models;

use App\Domain\Notifications\Enums\Status;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationStatusHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'notification_id',
        'status',
        'provider_message_id',
        'error',
    ];

    protected function casts(): array
    {
        return [
            'status' => Status::class,
        ];
    }

    public function notification(): BelongsTo
    {
        return $this->belongsTo(Notification::class);
    }
}
