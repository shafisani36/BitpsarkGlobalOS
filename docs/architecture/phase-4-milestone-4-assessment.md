# Phase 4, Milestone 4 — Architecture Assessment

**Date:** 2026-12-19

## 1. Existing Communication Infrastructure (Reused)
- `App\Kernel\Communication`: `IntegrationEvent`, `OutboxMessage`, `OutboxRecorder`, `DispatchOutboxCommand` (`FOR UPDATE` row locking), `PublishOutboxMessageJob` (`TenantAwareJob` with `failed()` hook), `ReplayOutboxCommand`, `InboxGuard` (transactional deduplication).
- **No duplicate outbox/inbox tables** will be created; we extend `outbox_messages` with `correlation_id`, `causation_id`, `producer`, and `metadata`.

## 2. Gaps Addressed in Milestone 4
1. **Synchronous Cross-Module Contracts:** Add `CustomerLookupContract` + `CustomerSummaryDTO` in `Modules/CRM/Interfaces/Contracts/` so Finance/Projects never query `crm_customers` directly.
2. **Durable Workflow Engine (`App\Kernel\Workflow`):** Versioned `WorkflowDefinition`s, `WorkflowInstance`s with validated `WorkflowState` machine, `WorkflowStep`s with idempotency keys and compensation, and `WorkflowApproval`s with separation-of-duties checks.
3. **Observability & Correlation:** Propagate `RequestContext::requestId()` into `outbox_messages.correlation_id` and `workflow_instances.correlation_id`.
