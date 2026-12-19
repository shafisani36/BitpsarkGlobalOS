# Phase 4, Milestone 2 — Subscription, Billing & Entitlement Architecture

**Date:** 2026-12-19

## 1. Bounded Contexts
- **`App\Kernel\Subscription`:** Plans, immutable `PlanVersion`s, `Subscription` lifecycle (`Trialing`, `Active`, `PastDue`, `GracePeriod`, `Suspended`, `Canceled`, `Expired`), `SubscriptionHistory`, `UsageMeteringService`, `BillingProviderInterface`, and `BillingWebhookService`.
- **`App\Kernel\Entitlement`:** `EntitlementService` (`hasModule()`, `hasFeature()`, `getLimit()`, `checkLimit()`, `assertEntitled()`, `getEffectiveEntitlements()`) and platform-admin-only `OrganizationEntitlementOverride`s.

## 2. Entitlement Resolution Algorithm
1. Verify organization is operational (`OrganizationStatus::isOperational()`).
2. Load active/trialing/grace-period subscription and its pinned `PlanVersion` (`PlanEntitlement`s).
3. If subscription is `Suspended`, `Canceled`, or `Expired`, paid capabilities resolve to `false` / `0`.
4. Merge explicit `OrganizationEntitlementOverride`s (filtering expired overrides).
5. Cache resolved entitlements in Redis (`entitlements:org:{id}`) and invalidate on subscription change or override mutation.

## 3. Quota Concurrency Strategy
- `UsageMeteringService::consume()` executes inside `DB::transaction()`:
  1. Check `usage_events` for `idempotency_key` (if present, return existing record without double-counting).
  2. Lock `usage_aggregates` row for `(organization_id, metric, period_start)` with `lockForUpdate()`.
  3. Verify `used + reserved + amount <= limit` from `EntitlementService::getLimit()`.
  4. Atomically increment `used` and insert `usage_events`.

## 4. Billing Webhook Flow
1. Receive `POST /api/v1/webhooks/billing/{provider}`.
2. Verify HMAC signature via `BillingProviderInterface::verifySignature()`.
3. Deduplicate by `(provider, external_event_id)` in `billing_events`.
4. Process state transition transactionally, invalidate entitlement cache, and write `AuditLogger` entry.
