<?php

declare(strict_types=1);

namespace App\Kernel\Communication\Outbox;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;

final class DispatchOutboxCommand extends Command
{
    protected $signature = 'outbox:dispatch {--limit=50}';

    protected $description = 'Dispatch pending transactional outbox messages to the queue';

    public function handle(): int
    {
        $limit = (int) $this->option('limit');

        $claimed = DB::transaction(function () use ($limit) {
            $messages = OutboxMessage::query()
                ->where('status', 'pending')
                ->where('available_at', '<=', now())
                ->orderBy('id')
                ->limit($limit)
                ->lockForUpdate()
                ->get();

            foreach ($messages as $message) {
                $message->update(['status' => 'dispatched']);
            }

            return $messages;
        });

        foreach ($claimed as $message) {
            try {
                Bus::dispatch(new PublishOutboxMessageJob($message->id, $message->tenant_id));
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
