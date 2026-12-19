# 06 — Multi-Tenant Security Audit

## 1. Tenant Isolation Architecture
- **HTTP Boundary**: `ResolveTenantMiddleware` requires `X-Organization-Id`, active `OrganizationMembership`, and operational `Organization`.
- **Database Schema**: All 9 tables carry `tenant_id` with `files` and `file_versions` enforcing `unique(['tenant_id', 'id'])` and composite foreign keys (`['tenant_id', 'file_id']`).
- **Cryptographic Binding**: `EncryptionContext` binds `tenant_id` into AES-256-GCM AAD for both DEK wrapping and file ciphertext.
- **Job Boundary**: `ScanUploadedFileJob` extends `TenantAwareJob` and clears `TenantContext` in `finally`.

## 2. PostgreSQL RLS Status
- PostgreSQL Row-Level Security (RLS) policies are **not** enabled on `files` / `file_versions` in `2026_01_06_000001_create_file_management_tables.php`. Isolation is enforced at the application query layer, composite FK layer, and cryptographic AAD layer. Direct SQL connections bypassing the application must not be granted to untrusted roles.
