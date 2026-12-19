# Phase 4, Milestone 3 — Module Lifecycle & Dependency Management Assessment

**Date:** 2026-12-19

## 1. Current Architecture & Reusable Components
- **Existing Registry:** `App\Kernel\ModuleRegistry` already owns `modules` table (`ModuleRecord`), `ManifestValidator`, `FilesystemModuleDiscovery`, `ModuleRegistryService`, `EnsureModuleEnabled`, and `ModuleRegistryController`. We will **extend** this bounded context rather than creating a duplicate registry.
- **Reusable Kernel Services:** `RbacService`, `OrganizationStatus`, `EntitlementService`, `AuditLogger`, `OutboxRecorder`, `TenantAwareJob`, `TenantContext`, `RequestContext`.

## 2. Gaps Addressed in Milestone 3
1. **Version & Dependency Relational Storage:** Add `module_versions` and `module_dependencies` (with `required`/`optional` and semver constraints).
2. **Organization Module Lifecycle State Machine:** Extend `organization_modules` with `OrganizationModuleStatus`, `module_version_id`, `health_status`, and lifecycle timestamps.
3. **Topological Dependency Resolver & Impact Analysis:** Cycle detection, topological install/enable order, entitlement checks on required dependencies, and reverse dependency impact reports before disable/uninstall.
4. **Durable Lifecycle Operations:** `module_operations`, `module_operation_steps`, `ExecuteModuleOperationJob` (`TenantAwareJob`) with idempotency keys and row-level locking.

## 3. Architecture & Flows

```mermaid
flowchart TD
    Req[Org Admin Request] --> Auth[Auth + Tenant + RBAC + Entitlement]
    Auth --> Dep[ModuleDependencyEngine]
    Dep --> Op[Persist ModuleOperation + Outbox]
    Op --> Job[ExecuteModuleOperationJob]
    Job --> State[Update organization_modules + Audit + Cache Invalidation]
```
