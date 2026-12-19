<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Application\Services;

use App\Kernel\Entitlement\Application\Services\EntitlementService;
use App\Kernel\Subscription\Infrastructure\Models\UsageAggregate;
use App\Kernel\Subscription\Infrastructure\Models\UsageEvent;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class UsageMeteringService
{
    public function __construct(
        private readonly EntitlementService $entitlements,
    ) {}

    public function consume(
        int $organizationId,
        string $metric,
        string $limitCapability,
        int $amount,
        string $idempotencyKey,
    ): UsageAggregate {
        if ($amount <= 0) {
            throw new RuntimeException('Usage consumption amount must be positive.');
        }

        return DB::transaction(function () use ($organizationId, $metric, $limitCapability, $amount, $idempotencyKey): UsageAggregate {
            $existing = UsageEvent::query()
                ->where('organization_id', $organizationId)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            $periodStart = now()->startOfMonth()->toDateString();
            $periodEnd = now()->endOfMonth()->toDateString();

            /** @var UsageAggregate $aggregate */
            $aggregate = UsageAggregate::query()->firstOrCreate(
                [
                    'organization_id' => $organizationId,
                    'metric' => $metric,
                    'period_start' => $periodStart,
                ],
                [
                    'period_end' => $periodEnd,
                    'used' => 0,
                    'reserved' => 0,
                ]
            );

            /** @var UsageAggregate $locked */
            $locked = UsageAggregate::query()->whereKey($aggregate->id)->lockForUpdate()->firstOrFail();

            if ($existing !== null) {
                return $locked;
            }

            $limit = $this->entitlements->getLimit($organizationId, $limitCapability);
            if (($locked->used + $locked->reserved + $amount) > $limit) {
                throw new RuntimeException("Quota exceeded for [{$limitCapability}] (limit: {$limit}).");
            }

            $locked->increment('used', $amount);

            UsageEvent::create([
                'organization_id' => $organizationId,
                'metric' => $metric,
                'idempotency_key' => $idempotencyKey,
                'amount' => $amount,
                'status' => 'committed',
                'occurred_at' => now(),
            ]);

            return $locked->fresh() ?? $locked;
        });
    }

    public function currentUsage(int $organizationId, string $metric): int
    {
        $periodStart = now()->startOfMonth()->toDateString();

        $aggregate = UsageAggregate::query()
            ->where('organization_id', $organizationId)
            ->where('metric', $metric)
            ->where('period_start', $periodStart)
            ->first();

        return $aggregate !== null ? $aggregate->used : 0;
    }
}
