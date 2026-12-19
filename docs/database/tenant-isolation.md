# Tenant Isolation & Database Integrity

- Every tenant-owned table includes `tenant_id` (referencing `organizations.id`), `created_at`, `updated_at`, and `deleted_at` where soft deletes apply.
- Global platform tables (`users`, `organizations`, `modules`) do **not** carry `tenant_id`.
- Child records referencing tenant-owned parents enforce tenant consistency via composite foreign keys or indexed `(tenant_id, id)` constraints.
- PostgreSQL Row-Level Security (RLS), when enabled in production, must use transaction-local `SET LOCAL app.current_tenant_id` inside a non-superuser application role.
