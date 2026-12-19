<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Application\Services;

use App\Kernel\FileManagement\Domain\Contracts\FileObjectStorageContract;
use App\Kernel\FileManagement\Domain\Enums\FileAction;
use App\Kernel\FileManagement\Domain\Enums\FileStatus;
use App\Kernel\FileManagement\Domain\Enums\ScanStatus;
use App\Kernel\FileManagement\Domain\Exceptions\FileAccessDeniedException;
use App\Kernel\FileManagement\Domain\Exceptions\FileSecurityException;
use App\Kernel\FileManagement\Domain\ValueObjects\EncryptionContext;
use App\Kernel\FileManagement\Domain\ValueObjects\StorageObjectReference;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\FileVersion;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\ManagedFile;

final class FileDownloadService
{
    public function __construct(
        private readonly FileAccessPolicy $policy,
        private readonly FileEncryptionService $encryption,
        private readonly FileObjectStorageContract $storage,
    ) {}

    /**
     * @return array{file: ManagedFile, version: FileVersion, plaintext: string}
     */
    public function download(
        int $tenantId,
        int $userId,
        int $fileId,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): array {
        $this->policy->authorize($userId, $tenantId, $fileId, FileAction::Download);

        $file = ManagedFile::query()
            ->where('tenant_id', $tenantId)
            ->where('id', $fileId)
            ->first();

        if (! $file instanceof ManagedFile || $file->status !== FileStatus::Active || $file->current_version_id === null) {
            throw new FileAccessDeniedException('File is not available for download.');
        }

        $version = FileVersion::query()
            ->where('tenant_id', $tenantId)
            ->where('file_id', $file->id)
            ->where('id', $file->current_version_id)
            ->first();

        if (! $version instanceof FileVersion || $version->is_quarantined || $version->scan_status !== ScanStatus::Clean) {
            throw new FileAccessDeniedException('File version has not passed security scanning.');
        }

        $plaintext = $this->decryptVersion($version);

        $this->policy->logAccess(
            $tenantId,
            $file->id,
            $version->id,
            $userId,
            FileAction::Download,
            'allowed',
            ['version_number' => $version->version_number],
            $ipAddress,
            $userAgent,
        );

        return [
            'file' => $file,
            'version' => $version,
            'plaintext' => $plaintext,
        ];
    }

    public function decryptVersion(FileVersion $version): string
    {
        $ref = new StorageObjectReference(
            driver: $version->storage_driver,
            bucket: $version->storage_bucket,
            objectKey: $version->object_key,
        );

        $ciphertext = $this->storage->getCiphertext($ref);
        $context = new EncryptionContext(
            tenantId: $version->tenant_id,
            fileId: $version->file_id,
            versionNumber: $version->version_number,
            kmsKeyId: $version->kms_key_id,
        );

        $plaintext = $this->encryption->decrypt(
            $ciphertext,
            $version->encrypted_dek,
            $version->encryption_iv,
            $version->encryption_tag,
            $context,
        );

        if (hash('sha256', $plaintext) !== $version->checksum_sha256) {
            throw new FileSecurityException('Decrypted file checksum mismatch.');
        }

        return $plaintext;
    }
}
