# Phase 4 — Database Design

## Milestone 1 Tables (Organization Lifecycle & Advanced RBAC)

| Table | Responsibility | Owning Context | PK | FKs | Tenant Owned | Unique Constraints | Deletion Policy |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `organizations` | Org identity & lifecycle state | Identity | `id` | `owner_user_id -> users.id` | Global root | `uuid`, `slug` | Soft delete |
| `organization_settings` | Timezone, currency, locale, branding | Identity | `id` | `organization_id -> organizations.id` | Yes (`organization_id`) | `organization_id` | Cascade |
| `organization_invitations` | Pending org invites & expiry | Identity | `id` | `organization_id`, `invited_by_user_id` | Yes (`organization_id`) | `token_hash`, `(organization_id, email)` | Cascade |
| `roles` | Org-scoped & system roles | Authorization | `id` | `organization_id -> organizations.id` | Yes (`organization_id`) | `(organization_id, slug)` | Cascade |
| `permissions` | Canonical permission definitions | Authorization | `id` | None | Global catalog | `name` | Restrict |
| `role_permissions` | Role-to-permission mapping | Authorization | `id` | `role_id`, `permission_id` | Via `role_id` | `(role_id, permission_id)` | Cascade |
| `user_roles` | User role & data scope assignment | Authorization | `id` | `organization_id`, `user_id`, `role_id` | Yes (`organization_id`) | `(organization_id, user_id, role_id)` | Cascade |

## Milestone 2 Tables (Subscriptions, Entitlements, Usage & Billing)

| Table | Responsibility | Owning Context | PK | FKs | Tenant Owned | Unique Constraints |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `plans` | Commercial plan catalog | Subscription | `id` | None | Global | `code` |
| `plan_versions` | Immutable plan pricing/terms | Subscription | `id` | `plan_id -> plans.id` | Global | `(plan_id, version)` |
| `plan_entitlements` | Capabilities & limits per version | Subscription | `id` | `plan_version_id` | Global | `(plan_version_id, capability)` |
| `subscriptions` | Org commercial subscription | Subscription | `id` | `organization_id`, `plan_version_id` | Yes | `organization_id` |
| `subscription_history` | Immutable lifecycle audit trail | Subscription | `id` | `subscription_id` | Via sub | None |
| `organization_entitlement_overrides` | Platform-admin overrides | Entitlement | `id` | `organization_id`, `granted_by_user_id` | Yes | `(organization_id, capability)` |
| `usage_aggregates` | Per-period atomic counters | Subscription | `id` | `organization_id` | Yes | `(organization_id, metric, period_start)` |
| `usage_events` | Idempotent usage event log | Subscription | `id` | `organization_id` | Yes | `(organization_id, idempotency_key)` |
| `billing_events` | Deduplicated provider webhooks | Subscription | `id` | `organization_id` (nullable) | Optional | `(provider, external_event_id)` |

## Milestone 3 Tables (Module Versions, Dependencies, Operations & Health)

| Table | Responsibility | Owning Context | PK | FKs | Tenant Owned | Unique Constraints |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `module_versions` | Published module releases & manifests | ModuleRegistry | `id` | `module_id -> modules.id` | Global | `(module_id, version)` |
| `module_dependencies` | Required/optional module constraints | ModuleRegistry | `id` | `module_version_id` | Global | `(module_version_id, dependency_code)` |
| `organization_modules` | Per-org install/enable/health state | ModuleRegistry | `id` | `organization_id`, `module_version_id` | Yes | `(organization_id, module_name)` |
| `module_operations` | Durable lifecycle operations | ModuleRegistry | `id` | `organization_id`, `actor_user_id` | Yes | `(organization_id, idempotency_key)` |
| `module_operation_steps` | Persistent step progress | ModuleRegistry | `id` | `operation_id -> module_operations.id` | Via op | `(operation_id, step_code)` |
| `module_health_checks` | Capability health diagnostics | ModuleRegistry | `id` | `organization_id` | Yes | None |

## Milestone 4 Tables (Outbox Extension & Durable Workflows)

| Table | Responsibility | Owning Context | PK | FKs | Tenant Owned | Unique Constraints |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `outbox_messages` | Transactional integration events | Communication | `id` | None | `tenant_id` | `event_id` |
| `workflow_definitions` | Versioned workflow templates | Workflow | `id` | None | Global | `(key, version)` |
| `workflow_instances` | Per-tenant durable workflow runs | Workflow | `id` | `organization_id`, `workflow_definition_id` | Yes | None |
| `workflow_steps` | Step execution & compensation state | Workflow | `id` | `workflow_instance_id` | Via instance | `(workflow_instance_id, step_order)` |
| `workflow_approvals` | Human approval checkpoints | Workflow | `id` | `organization_id`, `workflow_instance_id`, `workflow_step_id` | Yes | None |

## Planned Tables for Milestones 5–9
- **Milestone 5 (Files):** `files`, `file_resource_associations`, `file_access_logs`
- **Milestone 6 (Notifications):** `notifications`, `notification_preferences`, `notification_deliveries`
- **Milestones 8–9 (AI):** `ai_providers`, `ai_conversations`, `ai_messages`, `ai_tool_executions`, `ai_approvals`, `ai_usage_records`, `ai_memory_records`
