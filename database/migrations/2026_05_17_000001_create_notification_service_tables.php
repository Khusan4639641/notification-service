<?php

use App\Domain\Notifications\Enums\Status;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipients', function (Blueprint $table): void {
            $table->id();
            $table->string('identifier')->unique();
            $table->timestamps();
        });

        Schema::create('notification_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('channel');
            $table->text('message');
            $table->string('priority');
            $table->string('idempotency_key')->unique();
            $table->string('payload_hash', 64);
            $table->unsignedInteger('total_recipients');
            $table->timestamps();

            $table->index(['priority', 'created_at']);
        });

        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('notification_batch_id')->constrained('notification_batches')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('recipients')->cascadeOnDelete();
            $table->string('channel');
            $table->text('message');
            $table->string('priority');
            $table->string('status')->default(Status::Queued->value);
            $table->unsignedInteger('attempts')->default(0);
            $table->string('provider_message_id')->nullable();
            $table->string('idempotency_hash', 64)->unique();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->unique(['notification_batch_id', 'recipient_id']);
            $table->index(['status', 'priority', 'created_at']);
            $table->index('recipient_id');
        });

        Schema::create('notification_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('notification_id')->constrained('notifications')->cascadeOnDelete();
            $table->string('status');
            $table->string('provider_message_id')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['notification_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_status_histories');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('notification_batches');
        Schema::dropIfExists('recipients');
    }
};
