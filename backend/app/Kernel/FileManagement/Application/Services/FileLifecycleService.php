<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Application\Services;

use App\Kernel\Audit\AuditLogger;
use App\Kernel\FileManagement\Domain\Contracts\FileObjectStorageContract;
use App\Kernel\FileManagement\Domain\Enums\FileAction;
use App\Kernel\FileManagement\Domain\Enums\FileStatus;
use App\Kernel\FileManagement\Domain\Enums\ScanStatus;
use App\Kernel\FileManagement\Domain\Exceptions\FileAccessDeniedException;
use App\Kernel\FileManagement\Domain\Exceptions\FileSecurityException;
use App\Kernel\FileManagement\Domain\ValueObjects\StorageObjectReference;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\FileDeletionRequest;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\FileResourceAssociation;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\FileShare;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\FileVersion;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\ManagedFile;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class FileLifecycleService
{
    public function __construct(
        private readonly FileAccessPolicy $policy,
        private readonly FileDownloadService $downloader,
        private readonly FileObjectStorageContract $storage,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function associate(
        int $tenantId,
        int $userId,
        int $fileId,
        string $moduleCode,
        string $resourceType,
        string $resourceId,
    ): FileResourceAssociation {
        $this->policy->authorize($userId, $tenantId, $fileId, FileAction::Associate);

        $assoc = FileResourceAssociation::query()->firstOrCreate([
            'tenant_id' => $tenantId,
            'file_id' => $fileId,
            'module_code' => $moduleCode,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
        ], [
            'linked_by_user_id' => $userId,
        ]);

        $this->policy->logAccess($tenantId, $fileId, null, $userId, FileAction::Associate, 'allowed', [
            'module_code' => $moduleCode,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
        ]);

        return $assoc;
    }

    /**
     * @return array{share: FileShare, plain_token: string}
     */
    public function createShare(
        int $tenantId,
        int $userId,
        int $fileId,
        int $ttlHours = 24,
        ?int $maxDownloads = null,
    ): array {
        $this->policy->authorize($userId, $tenantId, $fileId, FileAction::Share);

        $maxTtl = (int) config('file_storage.sharing.max_ttl_hours', 168);
        $ttlHours = max(1, min($ttlHours, $maxTtl));

        $plainToken = Str::random(48);
        $share = FileShare::query()->create([
            'tenant_id' => $tenantId,
            'file_id' => $fileId,
            'created_by_user_id' => $userId,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addHours($ttlHours),
            'max_downloads' => $maxDownloads,
        ]);

        $this->policy->logAccess($tenantId, $fileId, null, $userId, FileAction::Share, 'allowed', [
            'share_id' => $share->id,
            'expires_at' => $share->expires_at->toIso8601String(),
        ]);

        return [
            'share' => $share,
            'plain_token' => $plainToken,
        ];
    }

    /**
     * @return array{file: ManagedFile, plaintext: string}
     */
    public function downloadViaShare(string $plainToken, ?string $ipAddress = null): array
    {
        $hash = hash('sha256', $plainToken);

        /** @var array{file: ManagedFile, plaintext: string} $result */
        $result = DB::transaction(function () use ($hash, $ipAddress): array {
            $share = FileShare::query()
                ->where('token_hash', $hash)
                ->lockForUpdate()
                ->first();

            if (! $share instanceof FileShare || ! $share->isValidNow()) {
                throw new FileAccessDeniedException('Share link is invalid, expired, or exhausted.');
            }

            $org = Organization::query()->find($share->tenant_id);
            if (! $org instanceof Organization || ! $org->status->isOperational()) {
                throw new FileAccessDeniedException('Owning organization is not operational.');
            }

            $file = ManagedFile::query()
                ->where('tenant_id', $share->tenant_id)
                ->where('id', $share->file_id)
                ->first();

            if (! $file instanceof ManagedFile || $file->status !== FileStatus::Active || ! $file->classification->allowsExternalShare()) {
                throw new FileAccessDeniedException('Shared file is unavailable.');
            }

            $version = FileVersion::query()
                ->where('tenant_id', $file->tenant_id)
                ->where('file_id', $file->id)
                ->where('id', $file->current_version_id)
                ->first();

            if (! $version instanceof FileVersion || $version->is_quarantined || $version->scan_status !== ScanStatus::Clean) {
                throw new FileAccessDeniedException('Shared file version is not clean.');
            }

            $plaintext = $this->downloader->decryptVersion($version);
            $share->increment('download_count');

            $this->policy->logAccess(
                $file->tenant_id,
                $file->id,
                $version->id,
                null,
                FileAction::Download,
                'allowed',
                ['via_share_id' => $share->id],
                $ipAddress,
            );

            return ['file' => $file, 'plaintext' => $plaintext];
        });

        return $result;
    }

    public function requestDeletion(
        int $tenantId,
        int $userId,
        int $fileId,
        ?string $reason = null,
        ?string $ipAddress = null,
    ): FileDeletionRequest {
        $this->policy->authorize($userId, $tenantId, $fileId, FileAction::Delete);

        $file = ManagedFile::query()
            ->where('tenant_id', $tenantId)
            ->where('id', $fileId)
            ->firstOrFail();

        if ($file->legal_hold) {
            throw new FileSecurityException('File is under legal hold and cannot be deleted.');
        }

        return DB::transaction(function () use ($tenantId, $userId, $file, $reason, $ipAddress): FileDeletionRequest {
            $request = FileDeletionRequest::query()->create([
                'tenant_id' => $tenantId,
                'file_id' => $file->id,
                'requested_by_user_id' => $userId,
                'status' => 'pending',
                'reason' => $reason,
                'scheduled_purge_at' => now()->addDays(30),
            ]);

            $file->update(['status' => FileStatus::DeletionPending]);
            $file->delete();

            $this->policy->logAccess($tenantId, $file->id, $file->current_version_id, $userId, FileAction::Delete, 'allowed', [
                'deletion_request_id' => $request->id,
            ], $ipAddress);

            $this->auditLogger->record('file.deletion_requested', $userId, 'file', (string) $file->id, [
                'tenant_id' => $tenantId,
                'deletion_request_id' => $request->id,
            ], $ipAddress);

            return $request;
        });
    }

    public function revokeShare(int $tenantId, int $userId, int $fileId, int $shareId): FileShare
    {
        $this->policy->authorize($userId, $tenantId, $fileId, FileAction::Share);

        $share = FileShare::query()
            ->where('tenant_id', $tenantId)
            ->where('file_id', $fileId)
            ->where('id', $shareId)
            ->firstOrFail();

        if ($share->revoked_at === null) {
            $share->update(['revoked_at' => now()]);
        }

        $this->policy->logAccess($tenantId, $fileId, null, $userId, FileAction::Share, 'allowed', [
            'share_id' => $share->id,
            'revoked' => true,
        ]);

        return $share;
    }

    public function purgeDeletedFile(int $tenantId, int $userId, int $fileId): void
    {
        $file = ManagedFile::withTrashed()
            ->where('tenant_id', $tenantId)
            ->where('id', $fileId)
            ->firstOrFail();

        if ($file->legal_hold) {
            throw new FileSecurityException('File is under legal hold and cannot be purged.');
        }

        $versions = FileVersion::query()
            ->where('tenant_id', $tenantId)
            ->where('file_id', $file->id)
            ->get();

        foreach ($versions as $version) {
            $this->storage->deleteObject(new StorageObjectReference(
                driver: $version->storage_driver,
                bucket: $version->storage_bucket,
                objectKey: $version->object_key,
            ));
        }

        DB::transaction(function () use ($tenantId, $userId, $file): void {
            $file->update(['status' => FileStatus::Deleted]);

            FileDeletionRequest::query()
                ->where('tenant_id', $tenantId)
                ->where('file_id', $file->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);

            $this->policy->logAccess($tenantId, $file->id, null, $userId, FileAction::Purge, 'allowed');
        });
    }
}
