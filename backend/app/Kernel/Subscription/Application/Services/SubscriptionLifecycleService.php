<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Application\Services;

use App\Kernel\Audit\AuditLogger;
use App\Kernel\Entitlement\Application\Services\EntitlementService;
use App\Kernel\Subscription\Domain\Enums\SubscriptionStatus;
use App\Kernel\Subscription\Infrastructure\Models\PlanVersion;
use App\Kernel\Subscription\Infrastructure\Models\Subscription;
use App\Kernel\Subscription\Infrastructure\Models\SubscriptionHistory;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class SubscriptionLifecycleService
{
    public function __construct(
        private readonly EntitlementService $entitlements,
        private readonly AuditLogger $audit,
    ) {}

    public function subscribe(
        int $organizationId,
        PlanVersion $planVersion,
        int $actorUserId,
        bool $withTrial = true,
    ): Subscription {
        return DB::transaction(function () use ($organizationId, $planVersion, $actorUserId, $withTrial): Subscription {
            $status = $withTrial && $planVersion->trial_days > 0
                ? SubscriptionStatus::Trialing
                : SubscriptionStatus::Active;

            $subscription = Subscription::query()->updateOrCreate(
                ['organization_id' => $organizationId],
                [
                    'plan_version_id' => $planVersion->id,
                    'status' => $status,
                    'trial_ends_at' => $status === SubscriptionStatus::Trialing ? now()->addDays($planVersion->trial_days) : null,
                    'current_period_start' => now(),
                    'current_period_end' => now()->addMonth(),
                    'canceled_at' => null,
                ]
            );

            SubscriptionHistory::create([
                'subscription_id' => $subscription->id,
                'from_status' => null,
                'to_status' => $status->value,
                'plan_version_id' => $planVersion->id,
                'actor_user_id' => $actorUserId,
                'reason' => 'Initial subscription',
                'occurred_at' => now(),
            ]);

            $this->entitlements->invalidateCache($organizationId);
            $this->audit->record('subscription.created', $actorUserId, 'subscription', (string) $subscription->id, [
                'organization_id' => $organizationId,
                'plan_version_id' => $planVersion->id,
                'status' => $status->value,
            ]);

            return $subscription;
        });
    }

    public function transitionStatus(
        Subscription $subscription,
        SubscriptionStatus $target,
        ?int $actorUserId = null,
        ?string $reason = null,
    ): Subscription {
        if (! $subscription->status->canTransitionTo($target)) {
            throw new InvalidArgumentException("Invalid subscription transition from {$subscription->status->value} to {$target->value}.");
        }

        return DB::transaction(function () use ($subscription, $target, $actorUserId, $reason): Subscription {
            $from = $subscription->status->value;

            $updates = ['status' => $target];
            if ($target === SubscriptionStatus::Canceled) {
                $updates['canceled_at'] = now();
            } elseif ($target === SubscriptionStatus::GracePeriod) {
                $updates['grace_ends_at'] = now()->addDays(7);
            } elseif ($target === SubscriptionStatus::Active) {
                $updates['grace_ends_at'] = null;
                $updates['canceled_at'] = null;
            }

            $subscription->forceFill($updates)->save();

            SubscriptionHistory::create([
                'subscription_id' => $subscription->id,
                'from_status' => $from,
                'to_status' => $target->value,
                'plan_version_id' => $subscription->plan_version_id,
                'actor_user_id' => $actorUserId,
                'reason' => $reason,
                'occurred_at' => now(),
            ]);

            $this->entitlements->invalidateCache($subscription->organization_id);
            $this->audit->record('subscription.status_changed', $actorUserId, 'subscription', (string) $subscription->id, [
                'from' => $from,
                'to' => $target->value,
                'reason' => $reason,
            ]);

            return $subscription;
        });
    }

    public function changePlanVersion(Subscription $subscription, PlanVersion $newVersion, int $actorUserId): Subscription
    {
        return DB::transaction(function () use ($subscription, $newVersion, $actorUserId): Subscription {
            $subscription->forceFill(['plan_version_id' => $newVersion->id])->save();

            SubscriptionHistory::create([
                'subscription_id' => $subscription->id,
                'from_status' => $subscription->status->value,
                'to_status' => $subscription->status->value,
                'plan_version_id' => $newVersion->id,
                'actor_user_id' => $actorUserId,
                'reason' => 'Plan version changed',
                'occurred_at' => now(),
            ]);

            $this->entitlements->invalidateCache($subscription->organization_id);
            $this->audit->record('subscription.plan_changed', $actorUserId, 'subscription', (string) $subscription->id, [
                'new_plan_version_id' => $newVersion->id,
            ]);

            return $subscription;
        });
    }
}
