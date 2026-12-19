<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->string('event_name', 150)->index();
            $table->string('event_version', 32)->default('v1');
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('aggregate_type', 100);
            $table->string('aggregate_id', 100);
            $table->json('payload');
            $table->timestamp('occurred_at');
            $table->timestamp('available_at')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->string('status', 32)->default('pending')->index();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['status', 'available_at']);
        });

        Schema::create('inbox_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_id');
            $table->string('consumer', 150);
            $table->timestamp('processed_at');
            $table->timestamps();

            $table->unique(['event_id', 'consumer']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbox_messages');
        Schema::dropIfExists('outbox_messages');
    }
};
