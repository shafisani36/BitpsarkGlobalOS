# 15 — Findings and Remediation

| ID | Severity | Component | Finding | Status |
|---|---|---|---|---|
| FM-01 | P1 | `FileAccessPolicy::authorize()` | Missing `DataScope` (`Own` vs `Organization`) check allowed `Own`-scoped users to access other users' files in the same tenant. | **FIXED** + Regression Tested |
| FM-02 | P1 | `FileUploadService::validateUploadConstraints()` | Weak MIME check allowed HTML/XSS disguised under `application/pdf` or `image/png`. | **FIXED** + Regression Tested |
| FM-03 | P1 | `FileLifecycleService::downloadViaShare()` | External share links continued serving files after owning `Organization` was suspended. | **FIXED** + Regression Tested |
| FM-04 | P1 | `ScanUploadedFileJob::execute()` / `failed()` | Missing `lockForUpdate()` + `Pending` guard and missing `failed()` fail-closed handler on scanner crash/timeout. | **FIXED** + Regression Tested |
| FM-05 | P2 | `FileUploadService::uploadBytes()` | Quota race condition and potential orphaned quarantine object on DB transaction rollback. | **FIXED** |
| FM-06 | P2 | `FileToolService` | Missing `feature.ai.assistant` entitlement check, binary MIME guard, and AI `view_metadata` audit log. | **FIXED** + Regression Tested |
| FM-07 | P2 | `FileLifecycleService` / `FileController` | Missing `revokeShare()` endpoint and `purgeDeletedFile()` physical-first deletion confirmation. | **FIXED** + Regression Tested |
| FM-08 | P2 | Infrastructure / Ops | Live AWS KMS, AWS S3, ClamAV daemon, PostgreSQL RLS, and chunked streaming encryption are not live-verified in local Docker. | **OPEN (Production Blocker)** |
