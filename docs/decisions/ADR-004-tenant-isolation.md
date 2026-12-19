# ADR-004: Multi-Tenant Isolation Model

- **Status:** Accepted
- **Context:** Users may belong to multiple organizations; tenant data leaks are unacceptable.
- **Decision:** Resolve `TenantContext` per request/job from authenticated user membership in `organization_memberships` (never trusting raw client headers without membership verification), scope tenant-owned queries, and clear context after request/job completion.
- **Consequences:** Prevents cross-tenant leaks across HTTP requests and queued jobs.
