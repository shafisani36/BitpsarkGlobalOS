# 11 — Events, Jobs and Reliability Audit

## 1. Queue & Job Reliability (`ScanUploadedFileJob.php`)
- Extends `TenantAwareJob` (restores and clears `TenantContext` around `execute()`).
- **Remediated (FM-04)**: `execute()` now runs inside `DB::transaction()` with `FileVersion::lockForUpdate()` and skips any version where `scan_status !== ScanStatus::Pending`, preventing duplicate or stale retries from re-promoting an already-scanned or infected file.
- **Remediated (FM-04)**: Added `failed(Throwable $e)` to mark `scan_status = ScanStatus::Failed` and `is_quarantined = true` (fail-closed) when the scanner crashes or times out.
- **Remediated (FM-05)**: `FileUploadService::uploadBytes()` uses `Cache::lock("file_quota:{$tenantId}", 10)` and cleans up quarantine storage objects if the DB transaction fails.
