# Tenant Security Architecture

- **Resolution:** `ResolveTenantMiddleware` reads `X-Organization-Id` only for authenticated users and verifies `MembershipStatus::Active` in `organization_memberships`.
- **Context Lifecycle:** `TenantContext` is registered as `scoped` in the Laravel container and cleared in `finally` blocks on every HTTP request and `TenantAwareJob`.
- **Persistence:** Tenant-owned tables include `tenant_id` foreign keys and tenant-scoped unique indexes (`['tenant_id', 'email']`, `['tenant_id', 'slug']`).
- **Cache & Storage:** `TenantCache` prefixes keys with `tenant:{id}:`; `TenantStorage` prefixes paths with `tenants/{id}/` and rejects `..` traversal.
