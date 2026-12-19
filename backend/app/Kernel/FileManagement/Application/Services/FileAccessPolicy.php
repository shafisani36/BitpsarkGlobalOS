<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Application\Services;

use App\Kernel\Authorization\Application\Services\RbacService;
use App\Kernel\Authorization\Domain\Enums\DataScope;
use App\Kernel\FileManagement\Domain\Contracts\FileAccessContract;
use App\Kernel\FileManagement\Domain\Enums\FileAction;
use App\Kernel\FileManagement\Domain\Exceptions\FileAccessDeniedException;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\FileAccessLog;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\ManagedFile;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;

final class FileAccessPolicy implements FileAccessContract
{
    public function __construct(
        private readonly RbacService $rbac,
    ) {}

    public function authorize(int $userId, int $tenantId, int $fileId, FileAction $action, bool $isAiActor = false): void
    {
        $file = ManagedFile::query()
            ->where('tenant_id', $tenantId)
            ->where('id', $fileId)
            ->first();

        if (! $file instanceof ManagedFile) {
            $this->logAccess($tenantId, $fileId, null, $userId, $action, 'denied', ['reason' => 'not_found_or_cross_tenant']);
            throw new FileAccessDeniedException('File not found in active tenant.');
        }

        $membership = OrganizationMembership::query()
            ->where('organization_id', $tenantId)
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->first();

        if (! $membership instanceof OrganizationMembership) {
            $this->logAccess($tenantId, $fileId, $file->current_version_id, $userId, $action, 'denied', ['reason' => 'inactive_membership']);
            throw new FileAccessDeniedException('Active organization membership is required.');
        }

        $permission = $this->permissionForAction($action);
        $requiredScope = $file->uploaded_by_user_id === $userId
            ? DataScope::Own
            : DataScope::Organization;

        if (! $this->rbac->allows($userId, $tenantId, $permission, $requiredScope)) {
            $this->logAccess($tenantId, $fileId, $file->current_version_id, $userId, $action, 'denied', ['reason' => 'missing_permission_or_scope', 'permission' => $permission, 'required_scope' => $requiredScope->value]);
            throw new FileAccessDeniedException("Missing permission [{$permission}] for required scope [{$requiredScope->value}].");
        }

        if ($action === FileAction::Share && ! $file->classification->allowsExternalShare()) {
            $this->logAccess($tenantId, $fileId, $file->current_version_id, $userId, $action, 'denied', ['reason' => 'classification_blocks_share']);
            throw new FileAccessDeniedException('External sharing is forbidden for this file classification.');
        }

        if ($isAiActor && ! $file->classification->allowsAiRead()) {
            $this->logAccess($tenantId, $fileId, $file->current_version_id, $userId, $action, 'denied', ['reason' => 'classification_blocks_ai']);
            throw new FileAccessDeniedException('AI access is forbidden for restricted files.');
        }
    }

    public function authorizeUpload(int $userId, int $tenantId): void
    {
        $membership = OrganizationMembership::query()
            ->where('organization_id', $tenantId)
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->first();

        if (! $membership instanceof OrganizationMembership) {
            throw new FileAccessDeniedException('Active organization membership is required.');
        }

        if (! $this->rbac->allows($userId, $tenantId, 'files.upload')) {
            throw new FileAccessDeniedException('Missing permission [files.upload].');
        }
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function logAccess(
        int $tenantId,
        ?int $fileId,
        ?int $fileVersionId,
        ?int $actorUserId,
        FileAction $action,
        string $outcome,
        array $metadata = [],
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): void {
        FileAccessLog::query()->create([
            'tenant_id' => $tenantId,
            'file_id' => $fileId,
            'file_version_id' => $fileVersionId,
            'actor_user_id' => $actorUserId,
            'action' => $action->value,
            'outcome' => $outcome,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent !== null ? substr($userAgent, 0, 255) : null,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }

    private function permissionForAction(FileAction $action): string
    {
        return match ($action) {
            FileAction::Upload => 'files.upload',
            FileAction::ViewMetadata, FileAction::AiRead => 'files.read',
            FileAction::Download => 'files.download',
            FileAction::Share => 'files.share',
            FileAction::Associate => 'files.associate',
            FileAction::Delete, FileAction::Purge => 'files.delete',
        };
    }
}
