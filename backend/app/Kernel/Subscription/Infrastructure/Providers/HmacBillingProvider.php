<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Infrastructure\Providers;

use App\Kernel\Subscription\Domain\Contracts\BillingProviderInterface;

final class HmacBillingProvider implements BillingProviderInterface
{
    public function __construct(
        private readonly string $webhookSecret,
    ) {}

    public function providerName(): string
    {
        return 'hmac';
    }

    public function verifySignature(string $payload, string $signatureHeader): bool
    {
        if ($this->webhookSecret === '' || $signatureHeader === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $payload, $this->webhookSecret);

        return hash_equals($expected, $signatureHeader);
    }

    public function normalizeWebhook(array $rawPayload): array
    {
        return [
            'external_event_id' => is_string($rawPayload['id'] ?? null) ? $rawPayload['id'] : '',
            'event_type' => is_string($rawPayload['type'] ?? null) ? $rawPayload['type'] : 'unknown',
            'organization_id' => is_numeric($rawPayload['organization_id'] ?? null) ? (int) $rawPayload['organization_id'] : null,
            'target_status' => is_string($rawPayload['target_status'] ?? null) ? $rawPayload['target_status'] : null,
        ];
    }
}
