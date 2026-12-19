# 09 — AI File Access Security Audit

## 1. AI Tool Controls (`FileToolService.php`)
- AI file operations (`searchFiles`, `getMetadata`, `readContent`) execute through `FileAccessPolicy::authorize(..., isAiActor: true)`, enforcing human user identity, tenant membership, RBAC + `DataScope`, and blocking `FileClassification::Restricted`.
- `readContent()` wraps output with `untrusted_document_content: true` and `security_notice` so prompt injections inside documents are treated as untrusted data.

## 2. Remediated Gaps (FM-06)
- Added `EntitlementService::hasFeature($tenantId, 'feature.ai.assistant')` check (fail-closed if organization lacks AI entitlement).
- Restricted `readContent()` to text-extractable MIME types (`text/plain`, `text/csv`, `application/json`) so raw binary ciphertext/PDF bytes are not returned as text.
- Added `FileAction::ViewMetadata` audit logging with `['ai_actor' => true]` on `getMetadata()`.
- **Documented Gap**: Vector/semantic search indexing is not yet implemented in Milestone 5.
