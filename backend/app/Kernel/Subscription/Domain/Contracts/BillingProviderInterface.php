<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Domain\Contracts;

interface BillingProviderInterface
{
    public function providerName(): string;

    public function verifySignature(string $payload, string $signatureHeader): bool;

    /**
     * @param  array<string, mixed>  $rawPayload
     * @return array{external_event_id: string, event_type: string, organization_id: int|null, target_status: string|null}
     */
    public function normalizeWebhook(array $rawPayload): array;
}
