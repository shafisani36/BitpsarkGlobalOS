# Phase 4 — Architecture Assessment

**Date:** 2026-12-19  
**Baseline:** PHP 8.4.29, Laravel v13.48.0, PostgreSQL 16.6, Redis 7.4.1, Pest v4.7.8 (29/29 passed), Larastan v3.16.0 (0 errors), Pint v1.33.0 (165/165 passed).

## 1. Current Architecture
- **Modular Monolith (`backend/app/`):** `Kernel/` (`Identity`, `Tenancy`, `Authorization`, `ModuleRegistry`, `Communication`, `Audit`), `Modules/` (`CRM`, `HR`, `Finance`), `Shared/`, and `Http/`.
- **Frontend (`frontend/src/`):** React 18 + TypeScript modular layout (`app/`, `kernel/`, `modules/`, `shared/`, `services/`).

## 2. Existing Reusable Services
- `TenantContext`, `ResolveTenantMiddleware`, `BelongsToTenant`, `TenantCache`, `TenantStorage`
- `AuthController`, `MfaController` (`TotpService`), `EnsurePlatformAdmin`, `PermissionGate`
- `AuditLogger`, `AuditLog` (immutable), `RequestIdMiddleware`, `IdempotencyMiddleware`
- `ModuleRegistryService`, `ManifestValidator`, `EnsureModuleEnabled`
- `OutboxRecorder`, `DispatchOutboxCommand`, `ReplayOutboxCommand`, `InboxGuard`, `TenantAwareJob`

## 3. Missing Infrastructure (Phase 4 Scope)
1. Organization lifecycle state machine, settings, invitations, onboarding, ownership transfer.
2. Database-backed RBAC (`roles`, `permissions`, `role_permissions`, `user_roles`, `DataScope`, cached evaluation).
3. Subscriptions, plans, quotas, usage metering, and entitlement engine.
4. Module activation hooks, dependency-aware deactivation, and organization-level settings.
5. Durable workflow engine (definitions, instances, steps, approvals, compensation).
6. Centralized file/document metadata, MIME/content validation, scanning interface, and quotas.
7. Centralized event-driven notifications (in-app, email, preferences, delivery tracking).
8. Platform vs Organization admin separation and observability health/metrics.
9. Agentic AI Gateway, Model Provider Registry, Tool Registry, Policy Engine, Approvals, Memory, and Usage Metering.

## 4. Existing Implementation Conflicts
- `Organization` currently uses a free-form `status` string without a state machine.
- `PermissionGate` uses a static `ROLE_PERMISSIONS` constant instead of DB-backed organization roles and `DataScope`.
- `OrganizationMembership` has `role` as a single string column rather than supporting multi-role/scoped RBAC assignments.

## 5. Required Database Changes
- Extend `organizations` (`pending|active|suspended|read_only|deletion_pending|deleted`, `archived_at`, `deletion_scheduled_at`).
- Add `organization_settings`, `organization_invitations`.
- Add `roles`, `permissions`, `role_permissions`, `user_roles`.
- Subsequent milestones: `plans`, `subscriptions`, `entitlements`, `usage_records`, `files`, `notifications`, `workflow_*`, `ai_*`.

## 6. Security Risks & Mitigations
- **Privilege Escalation:** Separate `is_platform_admin` from organization `owner`/`admin`; enforce deny-by-default `RbacService` and prevent users from assigning roles higher than their own.
- **Cross-Tenant Leaks:** All new tables (except global `plans`/`permissions`) carry `organization_id`/`tenant_id` FKs and composite unique constraints.
- **AI Bypass:** AI tools must execute through `AiPolicyEngine` + existing application services, never raw SQL.

## 7. Dependency Relationships
Milestone 1 (Org Lifecycle & RBAC) → Milestone 2 (Subscriptions & Entitlements) → Milestone 3 (Module Lifecycle) → Milestone 4 (Contracts, Events & Workflows) → Milestone 5 (Files) → Milestone 6 (Notifications) → Milestone 7 (Admin & Observability) → Milestones 8–9 (Agentic AI).

## 8. Proposed Implementation Sequence
Execute Milestones 1 through 9 sequentially, running migrations, Pint, Larastan, and Pest after each milestone before committing.

## 9. Testing Strategy
Every milestone includes Unit, Feature, Security (cross-tenant/escalation), and Architecture boundary tests executed against live PostgreSQL 16.6 and Redis 7.4.1 in Docker.

## 10. Migration & Compatibility Risks
All new migrations are additive (`2026_01_02_*`+) so existing `2026_01_01_*` data and tests remain backward-compatible.
