<?php

declare(strict_types=1);

namespace App\Kernel\Audit;

use App\Kernel\Tenancy\TenantContext;
use App\Shared\Support\RequestContext;

final class AuditLogger
{
    private const REDACTED_KEYS = ['password', 'password_confirmation', 'token', 'secret', 'mfa_secret', 'authorization'];

    public function __construct(
        private readonly RequestContext $requestContext,
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        string $event,
        ?int $actorUserId = null,
        ?string $targetType = null,
        ?string $targetId = null,
        array $metadata = [],
        ?string $ipAddress = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'request_id' => $this->requestContext->requestId(),
            'tenant_id' => $this->tenantContext->id(),
            'actor_user_id' => $actorUserId,
            'event' => $event,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'ip_address' => $ipAddress,
            'metadata' => $this->redact($metadata),
            'occurred_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function redact(array $data): array
    {
        $sanitized = [];
        foreach ($data as $key => $value) {
            if (in_array(strtolower((string) $key), self::REDACTED_KEYS, true)) {
                $sanitized[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->redact($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
