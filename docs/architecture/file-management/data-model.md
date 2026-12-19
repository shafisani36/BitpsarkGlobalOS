# File Management Data Model

All tables are owned by `App\Kernel\FileManagement` and enforce `tenant_id` scoping:

- `files`: Logical file record (`id`, `tenant_id`, `uploaded_by_user_id`, `original_name`, `mime_type`, `extension`, `size_bytes`, `classification`, `status`, `current_version_id`, `legal_hold`, `checksum_sha256`, `deleted_at`). Composite unique `(tenant_id, id)` supports tenant-safe FKs.
- `file_versions`: Immutable encrypted object versions (`tenant_id`, `file_id`, `version_number`, `storage_driver`, `storage_bucket`, `object_key`, `ciphertext_size_bytes`, `plaintext_size_bytes`, `checksum_sha256`, `encrypted_dek`, `encryption_iv`, `encryption_tag`, `encryption_algorithm`, `kms_key_id`, `scan_status`, `is_quarantined`).
- `file_upload_sessions`: Short-lived upload intent/quota reservation (`id`, `tenant_id`, `user_id`, `expected_size_bytes`, `mime_type`, `classification`, `status`, `expires_at`).
- `file_scan_results`: Malware/content scan audit (`tenant_id`, `file_version_id`, `scanner`, `status`, `engine_version`, `threat_name`, `details`, `scanned_at`).
- `file_resource_associations`: Links files to module records (`crm.customer`, `hr.employee`, `finance.invoice`, `projects.project`) via `(tenant_id, file_id, module_code, resource_type, resource_id)`.
- `file_shares`: Expiring token-hashed external/internal share links (`token_hash`, `expires_at`, `max_downloads`, `download_count`, `revoked_at`).
- `file_access_logs`: Append-only audit log of `upload`, `download`, `view_metadata`, `share_create`, `share_access`, `delete_request`, `purge`, `ai_read`.
- `file_retention_policies`: Per-tenant/classification retention days and auto-purge rules.
- `file_deletion_requests`: Lifecycle deletion workflow respecting `legal_hold` and retention policies.
