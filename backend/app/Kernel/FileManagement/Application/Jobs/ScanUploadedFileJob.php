<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Application\Jobs;

use App\Kernel\Communication\Jobs\TenantAwareJob;
use App\Kernel\FileManagement\Application\Services\FileEncryptionService;
use App\Kernel\FileManagement\Domain\Contracts\FileObjectStorageContract;
use App\Kernel\FileManagement\Domain\Contracts\FileScannerContract;
use App\Kernel\FileManagement\Domain\Enums\FileStatus;
use App\Kernel\FileManagement\Domain\Enums\ScanStatus;
use App\Kernel\FileManagement\Domain\ValueObjects\EncryptionContext;
use App\Kernel\FileManagement\Domain\ValueObjects\StorageObjectReference;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\FileScanResult;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\FileVersion;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\ManagedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ScanUploadedFileJob extends TenantAwareJob
{
    public function __construct(
        int $tenantId,
        public readonly int $fileVersionId,
    ) {
        parent::__construct($tenantId);
    }

    protected function execute(): void
    {
        $tenantId = $this->tenantId;
        if ($tenantId === null) {
            return;
        }

        /** @var FileObjectStorageContract $storage */
        $storage = app(FileObjectStorageContract::class);
        /** @var FileEncryptionService $encryption */
        $encryption = app(FileEncryptionService::class);
        /** @var FileScannerContract $scanner */
        $scanner = app(FileScannerContract::class);

        DB::transaction(function () use ($tenantId, $storage, $encryption, $scanner): void {
            $version = FileVersion::query()
                ->where('tenant_id', $tenantId)
                ->where('id', $this->fileVersionId)
                ->lockForUpdate()
                ->first();

            if (! $version instanceof FileVersion || $version->scan_status !== ScanStatus::Pending) {
                return;
            }

            $file = ManagedFile::query()
                ->where('tenant_id', $tenantId)
                ->where('id', $version->file_id)
                ->lockForUpdate()
                ->first();

            if (! $file instanceof ManagedFile) {
                return;
            }

            $quarantineRef = new StorageObjectReference(
                driver: $version->storage_driver,
                bucket: $version->storage_bucket,
                objectKey: $version->object_key,
            );

            $ciphertext = $storage->getCiphertext($quarantineRef);
            $context = new EncryptionContext(
                tenantId: $version->tenant_id,
                fileId: $version->file_id,
                versionNumber: $version->version_number,
                kmsKeyId: $version->kms_key_id,
            );

            $plaintext = $encryption->decrypt(
                $ciphertext,
                $version->encrypted_dek,
                $version->encryption_iv,
                $version->encryption_tag,
                $context,
            );

            $scanResult = $scanner->scan($plaintext, $file->mime_type, $file->original_name);

            FileScanResult::query()->create([
                'tenant_id' => $version->tenant_id,
                'file_version_id' => $version->id,
                'scanner' => $scanResult->scanner,
                'status' => $scanResult->status->value,
                'engine_version' => $scanResult->engineVersion,
                'threat_name' => $scanResult->threatName,
                'details' => $scanResult->details,
                'scanned_at' => now(),
            ]);

            if (! $scanResult->isClean()) {
                $version->update([
                    'scan_status' => $scanResult->status,
                    'is_quarantined' => true,
                ]);
                $file->update([
                    'status' => FileStatus::Infected,
                ]);

                return;
            }

            $privatePrefix = trim((string) config('file_storage.private_prefix', 'private-files'), '/');
            $cleanKey = sprintf('%s/%d/%s/v%d.enc', $privatePrefix, $file->tenant_id, $file->uuid, $version->version_number);

            if ($version->object_key !== $cleanKey) {
                $cleanRef = new StorageObjectReference(
                    driver: $version->storage_driver,
                    bucket: $version->storage_bucket,
                    objectKey: $cleanKey,
                );
                $storage->moveCiphertext($quarantineRef, $cleanRef);
                $version->object_key = $cleanKey;
            }

            $version->scan_status = ScanStatus::Clean;
            $version->is_quarantined = false;
            $version->save();

            $file->update([
                'status' => FileStatus::Active,
                'current_version_id' => $version->id,
                'checksum_sha256' => $version->checksum_sha256,
            ]);
        });
    }

    public function failed(Throwable $exception): void
    {
        if ($this->tenantId === null) {
            return;
        }

        $version = FileVersion::query()
            ->where('tenant_id', $this->tenantId)
            ->where('id', $this->fileVersionId)
            ->first();

        if (! $version instanceof FileVersion || $version->scan_status !== ScanStatus::Pending) {
            return;
        }

        $version->update([
            'scan_status' => ScanStatus::Failed,
            'is_quarantined' => true,
        ]);

        FileScanResult::query()->create([
            'tenant_id' => $version->tenant_id,
            'file_version_id' => $version->id,
            'scanner' => (string) config('file_storage.scanner.driver', 'basic_signature'),
            'status' => ScanStatus::Failed->value,
            'threat_name' => 'SCANNER_ERROR_FAIL_CLOSED',
            'details' => ['error' => substr($exception->getMessage(), 0, 500)],
            'scanned_at' => now(),
        ]);
    }
}
