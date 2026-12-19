<?php

declare(strict_types=1);

namespace App\Kernel\Communication\Inbox;

use Illuminate\Support\Facades\DB;

final class InboxGuard
{
    /**
     * Execute $callback only if ($eventId, $consumer) has not been processed before.
     */
    public function processOnce(string $eventId, string $consumer, callable $callback): bool
    {
        return DB::transaction(function () use ($eventId, $consumer, $callback): bool {
            $exists = DB::table('inbox_messages')
                ->where('event_id', $eventId)
                ->where('consumer', $consumer)
                ->exists();

            if ($exists) {
                return false;
            }

            $callback();

            DB::table('inbox_messages')->insert([
                'event_id' => $eventId,
                'consumer' => $consumer,
                'processed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return true;
        });
    }
}
