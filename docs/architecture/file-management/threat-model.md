# File Management Threat Model

| Threat / Attack Vector | Mitigation |
|---|---|
| Cross-tenant IDOR via `file_id` or `version_id` | Composite `(tenant_id, id)` queries + composite foreign keys + AAD binding (`tenant_id`, `file_id`, `version_number`) in AES-256-GCM |
| Public bucket / guessable object URLs | Private storage only; opaque UUID object keys (`private-files/{tenant_id}/{uuid}`); streaming through authorized API only |
| Malicious upload (PHP/SVG/HTML/polyglot/spoofed MIME) | Blocked extension list, magic-byte inspection via `finfo`, size/quota enforcement, quarantine-first staging, fail-closed `FileScannerContract` |
| Path traversal / null-byte injection in filenames | Filename sanitization stripping paths, control chars, and `\0`; storage keys are server-generated UUIDs |
| Storage breach / database dump | Envelope encryption: unique 256-bit DEK per file version wrapped by KMS; no plaintext DEKs persisted |
| Production misconfiguration using dev KMS | `FileManagementServiceProvider` throws `RuntimeException` on boot if `app()->isProduction()` and `kms.provider === 'local_development'` |
| AI prompt injection / unauthorized AI file exfiltration | AI tools execute through `FileToolService` which re-validates user + tenant + `FileAccessPolicy`, blocks `restricted` files by default, and wraps extracted text as untrusted data |
| Unaudited access or silent deletion | Immutable `file_access_logs`, soft-delete -> `file_deletion_requests` -> retention policy enforcement |
