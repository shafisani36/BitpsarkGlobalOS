<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Application\Services;

use App\Kernel\Audit\AuditLogger;
use App\Kernel\Subscription\Domain\Contracts\BillingProviderInterface;
use App\Kernel\Subscription\Domain\Enums\SubscriptionStatus;
use App\Kernel\Subscription\Infrastructure\Models\BillingEvent;
use App\Kernel\Subscription\Infrastructure\Models\Subscription;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class BillingWebhookService
{
    public function __construct(
        private readonly BillingProviderInterface $provider,
        private readonly SubscriptionLifecycleService $lifecycle,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $decodedPayload
     */
    public function handle(string $rawPayload, string $signatureHeader, array $decodedPayload): BillingEvent
    {
        if (! $this->provider->verifySignature($rawPayload, $signatureHeader)) {
            throw new RuntimeException('Invalid billing webhook signature.');
        }

        $normalized = $this->provider->normalizeWebhook($decodedPayload);
        if ($normalized['external_event_id'] === '') {
            throw new RuntimeException('Webhook payload is missing external event ID.');
        }

        return DB::transaction(function () use ($normalized, $decodedPayload): BillingEvent {
            $existing = BillingEvent::query()
                ->where('provider', $this->provider->providerName())
                ->where('external_event_id', $normalized['external_event_id'])
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $event = BillingEvent::create([
                'provider' => $this->provider->providerName(),
                'external_event_id' => $normalized['external_event_id'],
                'event_type' => $normalized['event_type'],
                'organization_id' => $normalized['organization_id'],
                'payload' => $decodedPayload,
                'status' => 'processing',
                'attempts' => 1,
            ]);

            if ($normalized['organization_id'] !== null && $normalized['target_status'] !== null) {
                $subscription = Subscription::query()
                    ->where('organization_id', $normalized['organization_id'])
                    ->first();

                if ($subscription !== null) {
                    $target = SubscriptionStatus::from($normalized['target_status']);
                    if ($subscription->status !== $target && $subscription->status->canTransitionTo($target)) {
                        $this->lifecycle->transitionStatus($subscription, $target, null, "Webhook {$normalized['event_type']}");
                    }
                }
            }

            $event->update([
                'status' => 'processed',
                'processed_at' => now(),
            ]);

            $this->audit->record('billing.webhook_processed', null, 'billing_event', (string) $event->id, [
                'provider' => $this->provider->providerName(),
                'event_type' => $normalized['event_type'],
            ]);

            return $event;
        });
    }
}
