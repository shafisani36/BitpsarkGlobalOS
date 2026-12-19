<?php

declare(strict_types=1);

namespace App\Kernel\Communication\Outbox;

use App\Kernel\Communication\Contracts\IntegrationEvent;

final class OutboxRecorder
{
    public function record(IntegrationEvent $event): OutboxMessage
    {
        return OutboxMessage::query()->create([
            'event_id' => $event->eventId(),
            'event_name' => $event->eventName(),
            'event_version' => $event->eventVersion(),
            'tenant_id' => $event->tenantId(),
            'aggregate_type' => $event->aggregateType(),
            'aggregate_id' => $event->aggregateId(),
            'payload' => $event->payload(),
            'occurred_at' => $event->occurredAt(),
            'available_at' => now(),
            'attempts' => 0,
            'status' => 'pending',
        ]);
    }
}
