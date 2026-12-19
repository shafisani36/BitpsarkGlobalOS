# File Management API & AI Contracts

## HTTP Endpoints (`/api/v1/files`)

All endpoints require `auth:sanctum` and `ResolveTenantMiddleware` (`X-Organization-Id`):

- `GET /api/v1/files` — List tenant-scoped files (paginated, filterable by `module_code`, `resource_type`, `resource_id`, `classification`).
- `POST /api/v1/files/upload` — Multipart upload: validates MIME/magic-bytes/size/quota, encrypts with per-version DEK, stages in quarantine, runs scan, publishes if clean.
- `GET /api/v1/files/{fileId}` — Fetch file metadata & versions (policy + audit logged).
- `GET /api/v1/files/{fileId}/download` — Policy-checked, clean-verified, decrypted streaming download.
- `POST /api/v1/files/{fileId}/associations` — Attach file to a module resource (`module_code`, `resource_type`, `resource_id`).
- `POST /api/v1/files/{fileId}/shares` — Create expiring share link (blocked for `confidential` and `restricted`).
- `DELETE /api/v1/files/{fileId}` — Request soft-delete / deletion (blocked if `legal_hold = true`).

## Public Share Endpoint

- `GET /api/v1/file-shares/{token}` — Validates SHA-256 token hash, expiration, revocation, download limit, and streams decrypted clean file.

## AI Tool Contracts (`FileToolService`)

- `files.search` — Metadata search scoped to `tenant_id` and user's permitted classifications/modules.
- `files.get_metadata` — Policy-checked metadata lookup.
- `files.read_content` — Policy-checked content extraction; denies `restricted` files, records `ai_read` audit event, and marks output as `untrusted_document_content`.
