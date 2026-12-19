<?php

declare(strict_types=1);

namespace App\Kernel\Communication\Outbox;

use App\Kernel\Communication\Jobs\TenantAwareJob;
use Illuminate\Support\Facades\Event;

final class PublishOutboxMessageJob extends TenantAwareJob
{
    public function __construct(
        public readonly int $outboxMessageId,
        ?int $tenantId,
    ) {
        parent::__construct($tenantId);
        $this->onQueue('outbox');
    }

    protected function execute(): void
    {
        $message = OutboxMessage::query()->find($this->outboxMessageId);
        if ($message === null) {
            return;
        }

        Event::dispatch($message->event_name, [$message->payload, $message->event_id]);

        $message->update([
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        OutboxMessage::query()
            ->where('id', $this->outboxMessageId)
            ->update([
                'status' => 'failed',
                'last_error' => $exception->getMessage(),
            ]);
    }
}
