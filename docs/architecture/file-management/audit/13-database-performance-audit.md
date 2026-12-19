# 13 — Database and Performance Audit

## 1. Schema & Referential Integrity
- `2026_01_06_000001_create_file_management_tables.php` enforces `unique(['tenant_id', 'id'])` on `files` and `file_versions`, plus composite foreign keys `(['tenant_id', 'file_id'])` and `(['tenant_id', 'file_version_id'])` to prevent cross-tenant relational linking at the DB layer.
- `file_versions` enforces `unique(['tenant_id', 'file_id', 'version_number'])` and `unique(['storage_bucket', 'object_key'])`.

## 2. Memory & Throughput Bounds
- Uploads are bounded by `max_file_size_bytes = 52428800` (50 MB) in `config/file_storage.php`.
- Chunked streaming encryption is not implemented; files up to 50 MB are encrypted/decrypted in PHP memory.
- Quota calculation is serialized per tenant via `Cache::lock("file_quota:{$tenantId}", 10)` (FM-05).
