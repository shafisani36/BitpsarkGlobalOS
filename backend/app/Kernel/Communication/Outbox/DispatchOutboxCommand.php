<?php

declare(strict_types=1);

namespace App\Kernel\Communication\Outbox;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;

final class DispatchOutboxCommand extends Command
{
    protected $signature = 'outbox:dispatch {--limit=50}';

    protected $description = 'Dispatch pending transactional outbox messages to the queue';

    public function handle(): int
    {
        $messages = OutboxMessage::query()
            ->where('status', 'pending')
            ->where('available_at', '<=', now())
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->get();

        foreach ($messages as $message) {
            try {
                Bus::dispatch(new PublishOutboxMessageJob($message->id, $message->tenant_id));
                $message->update([
                    'status' => 'dispatched',
                    'published_at' => now(),
                ]);
            } catch (\Throwable $e) {
                $attempts = $message->attempts + 1;
                $message->update([
                    'attempts' => $attempts,
                    'status' => $attempts >= 5 ? 'failed' : 'pending',
                    'available_at' => now()->addSeconds(min(300, 10 * $attempts)),
                    'last_error' => $e->getMessage(),
                ]);
            }
        }

        return self::SUCCESS;
    }
}
