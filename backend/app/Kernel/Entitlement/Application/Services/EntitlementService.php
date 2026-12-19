<?php

declare(strict_types=1);

namespace App\Kernel\Entitlement\Application\Services;

use App\Kernel\Audit\AuditLogger;
use App\Kernel\Entitlement\Infrastructure\Models\OrganizationEntitlementOverride;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Subscription\Infrastructure\Models\Subscription;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

final class EntitlementService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function hasModule(int $organizationId, string $moduleName): bool
    {
        return $this->hasFeature($organizationId, "module.{$moduleName}");
    }

    public function hasFeature(int $organizationId, string $capability): bool
    {
        $effective = $this->getEffectiveEntitlements($organizationId);
        $entry = $effective[$capability] ?? null;

        if ($entry === null) {
            return false;
        }

        return filter_var($entry['value'], FILTER_VALIDATE_BOOLEAN);
    }

    public function getLimit(int $organizationId, string $capability): int
    {
        $effective = $this->getEffectiveEntitlements($organizationId);
        $entry = $effective[$capability] ?? null;

        if ($entry === null) {
            return 0;
        }

        return max(0, (int) $entry['value']);
    }

    public function checkLimit(int $organizationId, string $capability, int $proposedTotal): bool
    {
        return $proposedTotal <= $this->getLimit($organizationId, $capability);
    }

    public function assertEntitled(int $organizationId, string $capability): void
    {
        if (! $this->hasFeature($organizationId, $capability)) {
            throw new RuntimeException("Organization [{$organizationId}] is not entitled to [{$capability}].");
        }
    }

    /**
     * @return array<string, array{type: string, value: string}>
     */
    public function getEffectiveEntitlements(int $organizationId): array
    {
        return Cache::remember($this->cacheKey($organizationId), 300, function () use ($organizationId): array {
            $org = Organization::query()->find($organizationId);
            if ($org === null || ! $org->status->isOperational()) {
                return [];
            }

            $map = [];

            $subscription = Subscription::query()
                ->with('planVersion.entitlements')
                ->where('organization_id', $organizationId)
                ->first();

            if ($subscription !== null && $subscription->status->grantsAccess() && $subscription->planVersion !== null) {
                foreach ($subscription->planVersion->entitlements as $entitlement) {
                    $map[$entitlement->capability] = [
                        'type' => $entitlement->type,
                        'value' => $entitlement->value,
                    ];
                }
            }

            $overrides = OrganizationEntitlementOverride::query()
                ->where('organization_id', $organizationId)
                ->where(function ($query): void {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->get();

            foreach ($overrides as $override) {
                $map[$override->capability] = [
                    'type' => $override->type,
                    'value' => $override->value,
                ];
            }

            return $map;
        });
    }

    public function setOverride(
        int $organizationId,
        int $platformAdminUserId,
        string $capability,
        string $type,
        string $value,
        ?string $reason = null,
    ): OrganizationEntitlementOverride {
        $override = OrganizationEntitlementOverride::query()->updateOrCreate(
            ['organization_id' => $organizationId, 'capability' => $capability],
            [
                'type' => $type,
                'value' => $value,
                'granted_by_user_id' => $platformAdminUserId,
                'reason' => $reason,
            ]
        );

        $this->invalidateCache($organizationId);

        $this->audit->record('entitlement.override_set', $platformAdminUserId, 'organization', (string) $organizationId, [
            'capability' => $capability,
            'value' => $value,
            'reason' => $reason,
        ]);

        return $override;
    }

    public function invalidateCache(int $organizationId): void
    {
        Cache::forget($this->cacheKey($organizationId));
    }

    private function cacheKey(int $organizationId): string
    {
        return "entitlements:org:{$organizationId}";
    }
}
