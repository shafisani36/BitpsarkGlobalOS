<?php

declare(strict_types=1);

namespace App\Kernel\Communication\Contracts;

use DateTimeImmutable;

interface IntegrationEvent
{
    public function eventId(): string;

    public function eventName(): string;

    public function eventVersion(): string;

    public function tenantId(): ?int;

    public function aggregateType(): string;

    public function aggregateId(): string;

    public function occurredAt(): DateTimeImmutable;

    /**
     * @return array<string, mixed>
     */
    public function payload(): array;
}
