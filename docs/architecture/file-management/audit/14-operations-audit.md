# 14 — Observability and Incident Response Audit

## 1. Audit Trail Coverage
- `file_access_logs` records `upload`, `view_metadata`, `download`, `share`, `associate`, `delete`, `purge`, and `ai_read` with `tenant_id`, `file_id`, `file_version_id`, `actor_user_id`, `outcome` (`allowed`/`denied`/`quarantined`), `ip_address`, `user_agent`, and `created_at`.
- `AuditLogger` records `file.uploaded` and `file.deletion_requested` without secrets, plaintext DEKs, or raw share tokens.

## 2. Incident Response Checklist
1. **Cross-Tenant Access**: Revoke affected user sessions/tokens, inspect `file_access_logs` where `outcome='denied'` or anomalous `tenant_id`, verify `RbacService` and `OrganizationMembership`.
2. **Compromised Share Link**: Call `revokeShare()` (`DELETE /api/v1/files/{fileId}/shares/{shareId}`), check `file_shares.download_count` and `file_access_logs`.
3. **Malware Detection**: Confirm `files.status = 'infected'` and `file_versions.is_quarantined = true`; purge quarantined object after forensic capture.
4. **KMS / Storage Outage**: `FileManagementServiceProvider` and `FileDownloadService` fail closed; monitor `failed_jobs` and `file_scan_results` (`status='failed'`).
