# 10 — Sharing, Retention and Deletion Audit

## 1. External Sharing (`FileShare` & `FileLifecycleService`)
- Tokens are 48-character random strings returned once on creation and stored as SHA-256 hashes (`token_hash`).
- `FileClassification::Confidential` and `Restricted` are blocked from external sharing.
- **Remediated (FM-03, FM-07)**: `downloadViaShare()` now verifies the owning `Organization` is operational, and `revokeShare()` + `DELETE /api/v1/files/{fileId}/shares/{shareId}` allow immediate revocation.

## 2. Retention, Legal Hold & Physical Purge
- `requestDeletion()` blocks deletion with `409 FILE_LEGAL_HOLD` if `legal_hold = true`.
- **Remediated (FM-07)**: Added `purgeDeletedFile()` which deletes physical objects from `FileObjectStorageContract` *before* marking `FileStatus::Deleted` and `FileDeletionRequest::completed_at`.
