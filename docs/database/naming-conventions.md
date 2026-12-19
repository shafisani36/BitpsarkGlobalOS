# Database Naming Conventions & Ownership

- **Tables:** `snake_case`, plural (`organizations`, `organization_memberships`, `outbox_messages`). Module tables are prefixed or schema-scoped (`crm_customers`).
- **Timestamps:** Stored in UTC (`created_at`, `updated_at`, `occurred_at`, `published_at`).
- **Money:** `DECIMAL(18, 4)` + explicit ISO-4217 `currency` code.
- **Migration Ownership:** Platform/kernel owns `backend/database/migrations/` and `Kernel/*/Database/Migrations/`. Each module owns `app/Modules/<Module>/Database/Migrations/`.
