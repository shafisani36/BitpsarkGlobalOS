# Foundation Security Review & Threat Model

**Date:** 2026-12-18  
**Scope:** BitSpark AI Platform Backend (`Kernel`, `Modules`, `Shared`, `Http`, `Database`, `Docker`)

## 1. Threat Model & Attack Surface

| Surface | Threat | Mitigation Implemented | Residual Risk / Next Step |
| :--- | :--- | :--- | :--- |
| **Authentication** | Credential stuffing / session hijacking | Sanctum stateful SPA session (`http_only=true`, `same_site=lax`, `encrypt=true`), `throttle:10,1` on `/api/v1/auth/login`, session regeneration on login | Add account lockout / MFA in Phase 2 |
| **Tenant Isolation (IDOR)** | Client spoofing `X-Organization-Id` to access another tenant | `ResolveTenantMiddleware` verifies `auth()->user()` has `MembershipStatus::Active` in `organization_memberships`; `EloquentCustomerRepository` scopes all queries by `TenantContext::id()` | Apply `tenant_id` scoping trait + composite FKs to all future module tables |
| **Module Discovery & Registration** | Arbitrary class execution via untrusted `provider_class` | `ModuleRegistry` endpoints protected by `auth:sanctum` + `throttle:60,1`; `ManifestValidator` checks semver, `class_exists()`, capability format, and circular dependencies | Restrict `POST /api/v1/modules` to platform super-admin policy and enforce `ServiceProvider` subclass check |
| **Error & Log Leakage** | Stack traces, SQL, or credentials exposed in API responses or logs | `bootstrap/app.php` renders sanitized `ApiResponse::error()` JSON; `RequestIdMiddleware` binds correlation ID without logging credentials | Add automated log-redaction test for passwords/tokens |
| **Queue & Outbox** | Lost events on rollback or duplicate consumer execution | `OutboxRecorder` persists in DB transaction; `InboxGuard` deduplicates `(event_id, consumer)`; `PublishOutboxMessageJob::failed()` marks `outbox_messages.status = 'failed'` | Add dead-letter alerting and `outbox:dispatch` scheduler entry |

## 2. Defects Found & Remediated During Verification

1. **Module Discovery Path Mismatch:** `FilesystemModuleDiscovery` looked for `module.json` at the module root instead of `Manifest/module.json`, which would cause zero modules to be discovered. **Fixed** in `FilesystemModuleDiscovery.php`.
2. **Unauthenticated Module & Business Routes:** `/api/v1/modules`, `/api/v1/crm/*`, `/api/v1/hr/*`, `/api/v1/finance/*`, and `/api/v1/projects` lacked `auth:sanctum` and `ResolveTenantMiddleware`. **Fixed** across all route files.
3. **Missing `tenant_id` on `crm_customers`:** `crm_customers` and `EloquentCustomerRepository` lacked `tenant_id` scoping (direct cross-tenant IDOR risk). **Fixed** in migration, `CustomerModel`, and `EloquentCustomerRepository`.
4. **Silent Outbox Failure State:** `PublishOutboxMessageJob` lacked a `failed()` hook to mark `outbox_messages.status = 'failed'`. **Fixed** in `PublishOutboxMessageJob.php`.
