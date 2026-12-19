# 07 — RBAC, DataScope and Resource Authorization Audit

## 1. Permission Mapping (`FileAccessPolicy.php`)
- `Upload` -> `files.upload`
- `ViewMetadata` / `AiRead` -> `files.read`
- `Download` -> `files.download`
- `Share` -> `files.share`
- `Associate` -> `files.associate`
- `Delete` / `Purge` -> `files.delete`

## 2. Remediated Authorization Defect (FM-01)
- Previously, `FileAccessPolicy::authorize()` called `$this->rbac->allows($userId, $tenantId, $permission)` without a `DataScope`. A user with `DataScope::Own` could access files uploaded by other users in the same organization.
- **Remediation**: `FileAccessPolicy::authorize()` now requires `DataScope::Own` when `$file->uploaded_by_user_id === $userId`, and `DataScope::Organization` otherwise. `RbacService::allows()` also enforces active membership and operational organization status.
