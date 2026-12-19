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

## Planned Tables for Milestones 3–9
- **Milestone 3 (Modules):** `organization_modules` (extended with version & health), `module_configurations`
- **Milestone 4 (Workflows):** `workflow_definitions`, `workflow_instances`, `workflow_steps`, `workflow_approvals`
- **Milestone 5 (Files):** `files`, `file_resource_associations`, `file_access_logs`
- **Milestone 6 (Notifications):** `notifications`, `notification_preferences`, `notification_deliveries`
- **Milestones 8–9 (AI):** `ai_providers`, `ai_conversations`, `ai_messages`, `ai_tool_executions`, `ai_approvals`, `ai_usage_records`, `ai_memory_records`
