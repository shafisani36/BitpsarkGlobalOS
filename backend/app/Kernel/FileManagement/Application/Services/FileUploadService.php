<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Application\Services;

use App\Kernel\Audit\AuditLogger;
use App\Kernel\Entitlement\Application\Services\EntitlementService;
use App\Kernel\FileManagement\Application\Jobs\ScanUploadedFileJob;
use App\Kernel\FileManagement\Domain\Contracts\FileObjectStorageContract;
use App\Kernel\FileManagement\Domain\Contracts\KeyManagementContract;
use App\Kernel\FileManagement\Domain\Enums\FileAction;
use App\Kernel\FileManagement\Domain\Enums\FileClassification;
use App\Kernel\FileManagement\Domain\Enums\FileStatus;
use App\Kernel\FileManagement\Domain\Enums\ScanStatus;
use App\Kernel\FileManagement\Domain\Exceptions\FileSecurityException;
use App\Kernel\FileManagement\Domain\ValueObjects\EncryptionContext;
use App\Kernel\FileManagement\Domain\ValueObjects\StorageObjectReference;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\FileUploadSession;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\FileVersion;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\ManagedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

final class FileUploadService
{
    public function __construct(
        private readonly FileAccessPolicy $policy,
        private readonly FileEncryptionService $encryption,
        private readonly FileObjectStorageContract $storage,
        private readonly KeyManagementContract $kms,
        private readonly EntitlementService $entitlements,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function uploadBytes(
        int $tenantId,
        int $userId,
        string $originalName,
        string $declaredMimeType,
        string $plaintextBytes,
        FileClassification $classification = FileClassification::Internal,
        ?string $ipAddress = null,
    ): ManagedFile {
        $this->policy->authorizeUpload($userId, $tenantId);

        $sanitizedName = $this->sanitizeFilename($originalName);
        $extension = strtolower((string) pathinfo($sanitizedName, PATHINFO_EXTENSION));
        $sizeBytes = strlen($plaintextBytes);

        $uuid = (string) Str::uuid();
        $quarantinePrefix = trim((string) config('file_storage.quarantine_prefix', 'quarantine-files'), '/');
        $quarantineKey = sprintf('%s/%d/%s/v1.enc', $quarantinePrefix, $tenantId, $uuid);
        $bucket = (string) config('filesystems.disks.'.config('file_storage.disk', 'local').'.bucket', 'local-private');
        $driver = (string) config('file_storage.driver', 'local');
        $storageRef = new StorageObjectReference($driver, $bucket, $quarantineKey);

        /** @var FileVersion $version */
        $version = Cache::lock("file_quota:{$tenantId}", 10)->block(5, function () use (
            $tenantId,
            $userId,
            $uuid,
            $sanitizedName,
            $declaredMimeType,
            $extension,
            $sizeBytes,
            $classification,
            $quarantineKey,
            $bucket,
            $driver,
            $plaintextBytes,
            $storageRef,
        ): FileVersion {
            $this->validateUploadConstraints($tenantId, $sanitizedName, $extension, $declaredMimeType, $plaintextBytes, $sizeBytes);

            try {
                return DB::transaction(function () use (
                    $tenantId,
                    $userId,
                    $uuid,
                    $sanitizedName,
                    $declaredMimeType,
                    $extension,
                    $sizeBytes,
                    $classification,
                    $quarantineKey,
                    $bucket,
                    $driver,
                    $plaintextBytes,
                    $storageRef,
                ): FileVersion {
                    $session = FileUploadSession::query()->create([
                        'session_uuid' => (string) Str::uuid(),
                        'tenant_id' => $tenantId,
                        'user_id' => $userId,
                        'original_name' => $sanitizedName,
                        'mime_type' => $declaredMimeType,
                        'expected_size_bytes' => $sizeBytes,
                        'classification' => $classification->value,
                        'status' => 'uploading',
                        'expires_at' => now()->addMinutes((int) config('file_storage.upload.session_ttl_minutes', 15)),
                    ]);

                    $file = ManagedFile::query()->create([
                        'uuid' => $uuid,
                        'tenant_id' => $tenantId,
                        'uploaded_by_user_id' => $userId,
                        'original_name' => $sanitizedName,
                        'mime_type' => $declaredMimeType,
                        'extension' => $extension,
                        'size_bytes' => $sizeBytes,
                        'classification' => $classification,
                        'status' => FileStatus::Quarantined,
                    ]);

                    $context = new EncryptionContext(
                        tenantId: $tenantId,
                        fileId: $file->id,
                        versionNumber: 1,
                        kmsKeyId: $this->kms->defaultKeyId(),
                    );

                    $encrypted = $this->encryption->encrypt($plaintextBytes, $context);
                    $this->storage->putCiphertext($storageRef, $encrypted['ciphertext']);

                    $version = FileVersion::query()->create([
                        'tenant_id' => $tenantId,
                        'file_id' => $file->id,
                        'version_number' => 1,
                        'storage_driver' => $driver,
                        'storage_bucket' => $bucket,
                        'object_key' => $quarantineKey,
                        'plaintext_size_bytes' => $sizeBytes,
                        'ciphertext_size_bytes' => strlen($encrypted['ciphertext']),
                        'checksum_sha256' => $encrypted['checksum_sha256'],
                        'encrypted_dek' => $encrypted['encrypted_dek'],
                        'encryption_iv' => $encrypted['iv'],
                        'encryption_tag' => $encrypted['tag'],
                        'encryption_algorithm' => $encrypted['algorithm'],
                        'kms_key_id' => $encrypted['kms_key_id'],
                        'scan_status' => ScanStatus::Pending,
                        'is_quarantined' => true,
                        'created_by_user_id' => $userId,
                    ]);

                    $session->update([
                        'status' => 'completed',
                        'file_id' => $file->id,
                    ]);

                    return $version;
                });
            } catch (Throwable $e) {
                $this->storage->deleteObject($storageRef);
                throw $e;
            }
        });

        ScanUploadedFileJob::dispatchSync($tenantId, $version->id);

        $file = ManagedFile::query()
            ->where('tenant_id', $tenantId)
            ->where('id', $version->file_id)
            ->firstOrFail();

        $this->policy->logAccess(
            $tenantId,
            $file->id,
            $version->id,
            $userId,
            FileAction::Upload,
            $file->status === FileStatus::Active ? 'allowed' : 'quarantined',
            ['status' => $file->status->value, 'size_bytes' => $sizeBytes],
            $ipAddress,
        );

        $this->auditLogger->record(
            'file.uploaded',
            $userId,
            'file',
            (string) $file->id,
            ['tenant_id' => $tenantId, 'status' => $file->status->value, 'classification' => $classification->value],
            $ipAddress,
        );

        return $file;
    }

    private function sanitizeFilename(string $originalName): string
    {
        if (str_contains($originalName, "\0")) {
            throw new FileSecurityException('Filename contains null byte.');
        }

        $base = basename(str_replace('\\', '/', $originalName));
        $sanitized = preg_replace('/[^A-Za-z0-9._-]/', '_', $base) ?? 'file';
        $sanitized = ltrim($sanitized, '.');

        if ($sanitized === '') {
            throw new FileSecurityException('Invalid filename.');
        }

        return substr($sanitized, 0, 255);
    }

    private function validateUploadConstraints(
        int $tenantId,
        string $sanitizedName,
        string $extension,
        string $declaredMimeType,
        string $plaintextBytes,
        int $sizeBytes,
    ): void {
        if ($sizeBytes <= 0) {
            throw new FileSecurityException('Empty files are not permitted.');
        }

        $maxSize = (int) config('file_storage.upload.max_file_size_bytes', 52_428_800);
        if ($sizeBytes > $maxSize) {
            throw new FileSecurityException('File exceeds maximum allowed size.');
        }

        /** @var list<string> $blockedExtensions */
        $blockedExtensions = config('file_storage.upload.blocked_extensions', []);
        if ($extension === '' || in_array($extension, $blockedExtensions, true)) {
            throw new FileSecurityException("File extension [{$extension}] is blocked.");
        }

        /** @var list<string> $allowedMimes */
        $allowedMimes = config('file_storage.upload.allowed_mime_types', []);
        if (! in_array($declaredMimeType, $allowedMimes, true)) {
            throw new FileSecurityException("MIME type [{$declaredMimeType}] is not allowed.");
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->buffer($plaintextBytes);
        if (! is_string($detectedMime) || ! $this->isMimeCompatible($declaredMimeType, $detectedMime)) {
            throw new FileSecurityException("Content MIME [{$detectedMime}] does not match declared [{$declaredMimeType}] for [{$sanitizedName}].");
        }

        $quota = $this->entitlements->getLimit($tenantId, 'limit.storage_bytes');
        if ($quota <= 0) {
            $quota = (int) config('file_storage.upload.default_org_storage_quota_bytes', 5_368_709_120);
        }

        $currentUsed = (int) ManagedFile::query()
            ->where('tenant_id', $tenantId)
            ->whereNull('deleted_at')
            ->sum('size_bytes');

        if (($currentUsed + $sizeBytes) > $quota) {
            throw new FileSecurityException('Organization storage quota exceeded.');
        }
    }

    private function isMimeCompatible(string $declared, string $detected): bool
    {
        if ($declared === $detected) {
            return true;
        }

        return match ($declared) {
            'text/csv' => in_array($detected, ['text/plain', 'text/csv', 'application/csv'], true),
            'application/json' => in_array($detected, ['text/plain', 'application/json'], true),
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => in_array($detected, [$declared, 'application/zip'], true),
            default => false,
        };
    }
}
