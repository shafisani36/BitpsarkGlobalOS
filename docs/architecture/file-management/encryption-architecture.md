# Envelope Encryption Architecture

## 1. Encryption Flow (Per File Version)

1. Generate a fresh 32-byte (256-bit) random Data Encryption Key (`DEK`) via `random_bytes(32)`.
2. Build Additional Authenticated Data (`AAD`) from `EncryptionContext`:
   - `tenant_id`
   - `file_id`
   - `version_number`
   - `kms_key_id`
3. Encrypt file bytes with `AES-256-GCM` (`openssl_encrypt` with 12-byte random IV and 16-byte authentication tag bound to `AAD`).
4. Wrap the plaintext `DEK` using `KeyManagementContract::wrapKey($dek, $context)`.
5. Persist `encrypted_dek`, `encryption_iv`, `encryption_tag`, `kms_key_id`, and `checksum_sha256` in `file_versions`; store only ciphertext in object storage.
6. Zero/discard plaintext `DEK` from memory immediately after encryption or decryption.

## 2. Tamper & Cross-Tenant Protection

- Modifying a single byte of ciphertext, `encryption_iv`, `encryption_tag`, or `AAD` (`tenant_id`, `file_id`, `version_number`) causes `AES-256-GCM` decryption to fail immediately with `DecryptionFailedException`.
- Even if a DB row were copied to another tenant, decrypting with the wrong `tenant_id` in `EncryptionContext` fails authentication.

## 3. KMS Providers

- `DevelopmentKeyProvider`: Uses HKDF-derived 256-bit key from `FILE_LOCAL_MASTER_KEY` (or `APP_KEY` fallback in local/testing only) + AES-256-GCM key wrapping bound to `AAD`.
- `AwsKmsKeyProvider`: Production KMS adapter interface (`aws/aws-sdk-php` KmsClient `generateDataKey` / `decrypt`).
- Production guard: `FileManagementServiceProvider` refuses to boot in `production` if `file_storage.kms.provider === 'local_development'`.
