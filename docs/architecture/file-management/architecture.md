# File & Document Management Architecture

## 1. Bounded Context

`App\Kernel\FileManagement` is a centralized platform Kernel subsystem with strict DDD boundaries:

- **Domain**: Pure entities/value objects/enums/contracts (`FileStatus`, `FileClassification`, `FileAction`, `ScanStatus`, `EncryptionContext`, `StorageObjectReference`, `FileObjectStorageContract`, `KeyManagementContract`, `FileScannerContract`, `FileAccessContract`). Zero dependencies on HTTP or Infrastructure.
- **Application**: Orchestration services (`FileUploadService`, `FileDownloadService`, `FileEncryptionService`, `FileAccessPolicy`, `FileLifecycleService`, `FileToolService`) and `ScanUploadedFileJob` (`TenantAwareJob`).
- **Infrastructure**: Eloquent persistence models, `DevelopmentKeyProvider` (AES-256-GCM envelope wrapping), `AwsKmsKeyProvider` (production interface), `S3CompatibleStorageAdapter` (Laravel Flysystem / SeaweedFS S3 / AWS S3), `BasicSignatureFileScanner`, and `FileManagementServiceProvider`.
- **Presentation**: `FileController` under `/api/v1/files/*`, guarded by `auth:sanctum`, `ResolveTenantMiddleware`, and `FileAccessPolicy`.

## 2. Trust Boundaries

1. **User / Browser / AI Runtime** -> Never receives storage credentials, S3 bucket names, object keys, or plaintext DEKs.
2. **Laravel API** -> Enforces identity, `TenantContext`, RBAC + ABAC (`FileAccessPolicy`), MIME/magic-byte validation, and quota checks.
3. **Quarantine & Scanner Worker** -> Newly uploaded bytes are encrypted and staged under `quarantine-files/{tenant_id}/{uuid}` until `ScanUploadedFileJob` marks the version `clean`.
4. **Protected Data Zone** -> PostgreSQL stores metadata + wrapped DEK (`encrypted_dek`); private object storage stores ciphertext only.
5. **Audit Ledger** -> Every upload, download, share creation/access, classification change, deletion request, and AI read is recorded in `file_access_logs` and `AuditLogger`.
