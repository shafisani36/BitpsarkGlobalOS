# 04 — Storage Security Audit

## 1. Object Storage Controls (`S3CompatibleStorageAdapter.php`)
- **Visibility**: Private (`visibility => 'private'`); no public URLs or presigned bucket policies are exposed.
- **Key Generation**: Server-generated UUID paths (`quarantine-files/{tenant_id}/{uuid}/v{n}.enc` -> `private-files/{tenant_id}/{uuid}/v{n}.enc`).
- **Path Traversal & Null-Byte Protection**: `validateKey()` rejects empty keys, `\0`, `..`, leading `/`, and Windows drive prefixes (`C:`).

## 2. Storage Authorization & Consistency
- Users cannot request objects by `object_key`; all access resolves through `ManagedFile` + `FileVersion` scoped by `tenant_id` and `FileAccessPolicy`.
- Quarantined objects (`is_quarantined = true` or `scan_status != clean`) are rejected by `FileDownloadService` and `FileLifecycleService::downloadViaShare()`.
- **Remediated Consistency Defect (FM-05)**: `FileUploadService::uploadBytes()` now cleans up the uploaded quarantine object if the DB transaction fails, preventing orphaned storage objects.
