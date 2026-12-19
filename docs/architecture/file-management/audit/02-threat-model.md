# 02 — STRIDE Security Threat Model

| ID | Category | Threat Scenario | Vulnerable Component | Existing / Remediated Controls |
|---|---|---|---|---|
| T1 | Spoofing | Forged `X-Organization-Id` or stolen share token | `ResolveTenantMiddleware`, `FileController` | Sanctum auth, active membership check, SHA-256 hashed 48-char random share tokens |
| T2 | Tampering | Bit-flipping ciphertext, IV, or swapping `encrypted_dek` across tenants/files | `FileEncryptionService`, `EncryptionContext` | AES-256-GCM 16-byte tag + AAD bound to `(tenant_id, file_id, version_number, kms_key_id)` + SHA-256 plaintext checksum |
| T3 | Repudiation | Unattributed file download, AI read, or deletion | `FileAccessPolicy`, `AuditLogger` | Append-only `file_access_logs` + `audit_logs` with actor, tenant, outcome, IP |
| T4 | Information Disclosure | Cross-tenant IDOR, `DataScope::Own` bypass, or AI reading `restricted` files | `FileAccessPolicy`, `FileToolService` | Composite `(tenant_id, id)` queries, `DataScope` enforcement (FM-01), AI `restricted` block |
| T5 | Denial of Service | Concurrent upload quota bypass, oversized files, EICAR/executable uploads | `FileUploadService`, `BasicSignatureFileScanner` | 50 MB cap, MIME parity check (FM-02), Redis quota lock (FM-05), quarantine-first fail-closed scan |
| T6 | Elevation of Privilege | Prompt injection in uploaded docs, suspended org share access, dev KMS in prod | `FileToolService`, `FileLifecycleService`, `FileManagementServiceProvider` | `untrusted_document_content` wrapper, org operational check on shares (FM-03), prod KMS boot guard |
