<?php

declare(strict_types=1);

namespace App\Kernel\Communication\Outbox;

use Illuminate\Console\Command;

final class ReplayOutboxCommand extends Command
{
    protected $signature = 'outbox:replay {--id= : Specific failed outbox message ID to replay}';

    protected $description = 'Safely re-queue failed outbox messages for delivery';

    public function handle(): int
    {
        $query = OutboxMessage::query()->where('status', 'failed');

        if ($this->option('id') !== null) {
            $query->where('id', (int) $this->option('id'));
        }

        $count = $query->update([
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now(),
            'last_error' => null,
        ]);

        $this->info("Re-queued {$count} failed outbox message(s).");

        return self::SUCCESS;
    }
}
