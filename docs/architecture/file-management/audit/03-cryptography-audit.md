# 03 — Cryptography and Encryption Audit

## 1. AES-256-GCM Verification (`FileEncryptionService.php`)
- **Cipher**: `aes-256-gcm` via `openssl_encrypt(..., OPENSSL_RAW_DATA, $iv, $tag, $context->toAad(), 16)`.
- **DEK Generation**: Fresh 32-byte key per version via `random_bytes(32)`.
- **IV**: Fresh 12-byte nonce per encryption via `random_bytes(12)`.
- **Authentication Tag**: 16 bytes (128-bit), verified on every decrypt; throws `DecryptionFailedException` on mismatch.
- **No insecure fallback**: Only `AES-256-GCM` is implemented; no CBC/ECB or unauthenticated mode exists.

## 2. Associated Authenticated Data (`EncryptionContext.php`)
- Format: `tenant:{tenantId}|file:{fileId}|version:{versionNumber}|kms:{kmsKeyId}`.
- Tested negative cases (all fail with `DecryptionFailedException`):
  - Wrong `tenantId`, wrong `fileId`, wrong `versionNumber`, wrong `kmsKeyId`, modified ciphertext, modified tag.

## 3. DEK & Key Management
- Plaintext DEKs are never persisted, logged, queued, or returned in HTTP responses.
- `FileVersion::$hidden` hides `encrypted_dek`, `encryption_iv`, `encryption_tag`, and `object_key`.
- **PHP Memory Limitation**: PHP strings are immutable/refcounted; `sodium_memzero` is not guaranteed across copies, so DEKs are scoped to local variables inside `encrypt()`/`decrypt()` and discarded on return.
- **Chunking**: Not implemented; `max_file_size_bytes` is bounded at 50 MB (`52,428,800` bytes) to bound PHP memory usage.
- **KMS Providers**:
  - `DevelopmentKeyProvider`: HKDF-SHA256 + AES-256-GCM wrapping; throws `FileSecurityException` if `isProduction` is true.
  - `AwsKmsKeyProvider`: Uses `Aws\Kms\KmsClient` `encrypt()`/`decrypt()` with `EncryptionContext`. **NOT RUN** against live AWS KMS in this Docker environment.
