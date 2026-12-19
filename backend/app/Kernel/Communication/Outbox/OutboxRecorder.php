<?php

declare(strict_types=1);

namespace App\Kernel\Communication\Outbox;

use App\Kernel\Communication\Contracts\IntegrationEvent;
use App\Shared\Support\RequestContext;

final class OutboxRecorder
{
    public function record(IntegrationEvent $event, string $producer = 'platform', ?string $causationId = null): OutboxMessage
    {
        return OutboxMessage::query()->create([
            'event_id' => $event->eventId(),
            'event_name' => $event->eventName(),
            'event_version' => $event->eventVersion(),
            'producer' => $producer,
            'tenant_id' => $event->tenantId(),
            'aggregate_type' => $event->aggregateType(),
            'aggregate_id' => $event->aggregateId(),
            'correlation_id' => app(RequestContext::class)->requestId(),
            'causation_id' => $causationId,
            'payload' => $event->payload(),
            'occurred_at' => $event->occurredAt(),
            'available_at' => now(),
            'attempts' => 0,
            'status' => 'pending',
        ]);
    }
}
