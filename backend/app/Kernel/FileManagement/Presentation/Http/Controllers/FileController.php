<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Kernel\FileManagement\Application\Services\FileAccessPolicy;
use App\Kernel\FileManagement\Application\Services\FileDownloadService;
use App\Kernel\FileManagement\Application\Services\FileLifecycleService;
use App\Kernel\FileManagement\Application\Services\FileUploadService;
use App\Kernel\FileManagement\Domain\Enums\FileAction;
use App\Kernel\FileManagement\Domain\Enums\FileClassification;
use App\Kernel\FileManagement\Domain\Enums\FileStatus;
use App\Kernel\FileManagement\Domain\Exceptions\FileAccessDeniedException;
use App\Kernel\FileManagement\Domain\Exceptions\FileSecurityException;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\ManagedFile;
use App\Kernel\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;

final class FileController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly FileAccessPolicy $policy,
        private readonly FileUploadService $uploader,
        private readonly FileDownloadService $downloader,
        private readonly FileLifecycleService $lifecycle,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $tenantId = (int) $this->tenantContext->id();
        /** @var User $user */
        $user = $request->user();

        $query = ManagedFile::query()
            ->where('tenant_id', $tenantId)
            ->orderByDesc('id');

        if ($request->filled('classification')) {
            $query->where('classification', (string) $request->string('classification'));
        }

        if ($request->filled('module_code')) {
            $moduleCode = (string) $request->string('module_code');
            $query->whereHas('associations', function ($q) use ($tenantId, $moduleCode): void {
                $q->where('tenant_id', $tenantId)->where('module_code', $moduleCode);
            });
        }

        $paginator = $query->paginate(20);
        $items = collect($paginator->items())->filter(function (ManagedFile $file) use ($user, $tenantId): bool {
            try {
                $this->policy->authorize($user->id, $tenantId, $file->id, FileAction::ViewMetadata);

                return true;
            } catch (FileAccessDeniedException) {
                return false;
            }
        })->values()->all();

        return ApiResponse::paginated($paginator, $items);
    }

    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file'],
            'classification' => ['nullable', 'string', 'in:public_internal,internal,confidential,restricted'],
        ]);

        /** @var UploadedFile $uploaded */
        $uploaded = $validated['file'];
        $realPath = $uploaded->getRealPath();
        $bytes = $realPath !== false ? file_get_contents($realPath) : false;

        if (! is_string($bytes)) {
            return ApiResponse::error('FILE_READ_ERROR', 'Unable to read uploaded file.', 422);
        }

        $tenantId = (int) $this->tenantContext->id();
        /** @var User $user */
        $user = $request->user();
        $classification = FileClassification::from((string) ($validated['classification'] ?? 'internal'));

        try {
            $file = $this->uploader->uploadBytes(
                tenantId: $tenantId,
                userId: $user->id,
                originalName: $uploaded->getClientOriginalName(),
                declaredMimeType: (string) ($uploaded->getClientMimeType() ?: 'application/octet-stream'),
                plaintextBytes: $bytes,
                classification: $classification,
                ipAddress: $request->ip(),
            );
        } catch (FileAccessDeniedException $e) {
            return ApiResponse::error('FILE_ACCESS_DENIED', $e->getMessage(), 403);
        } catch (FileSecurityException $e) {
            return ApiResponse::error('FILE_SECURITY_REJECTED', $e->getMessage(), 422);
        }

        if ($file->status === FileStatus::Infected) {
            return ApiResponse::error('FILE_QUARANTINED_INFECTED', 'Uploaded file failed malware scanning and remains quarantined.', 422);
        }

        return ApiResponse::success($file, 201);
    }

    public function show(Request $request, int $fileId): JsonResponse
    {
        $tenantId = (int) $this->tenantContext->id();
        /** @var User $user */
        $user = $request->user();

        try {
            $this->policy->authorize($user->id, $tenantId, $fileId, FileAction::ViewMetadata);
        } catch (FileAccessDeniedException $e) {
            return ApiResponse::error('FILE_ACCESS_DENIED', $e->getMessage(), 403);
        }

        $file = ManagedFile::query()
            ->where('tenant_id', $tenantId)
            ->where('id', $fileId)
            ->with(['associations'])
            ->firstOrFail();

        $this->policy->logAccess($tenantId, $file->id, $file->current_version_id, $user->id, FileAction::ViewMetadata, 'allowed', [], $request->ip(), $request->userAgent());

        return ApiResponse::success($file);
    }

    public function download(Request $request, int $fileId): Response|JsonResponse
    {
        $tenantId = (int) $this->tenantContext->id();
        /** @var User $user */
        $user = $request->user();

        try {
            $result = $this->downloader->download(
                tenantId: $tenantId,
                userId: $user->id,
                fileId: $fileId,
                ipAddress: $request->ip(),
                userAgent: $request->userAgent(),
            );
        } catch (FileAccessDeniedException $e) {
            return ApiResponse::error('FILE_ACCESS_DENIED', $e->getMessage(), 403);
        } catch (FileSecurityException $e) {
            return ApiResponse::error('FILE_INTEGRITY_ERROR', $e->getMessage(), 500);
        }

        $file = $result['file'];
        $safeName = str_replace(['"', "\r", "\n"], '', $file->original_name);

        return response($result['plaintext'], 200, [
            'Content-Type' => $file->mime_type,
            'Content-Disposition' => 'attachment; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function associate(Request $request, int $fileId): JsonResponse
    {
        $validated = $request->validate([
            'module_code' => ['required', 'string', 'max:64'],
            'resource_type' => ['required', 'string', 'max:100'],
            'resource_id' => ['required', 'string', 'max:100'],
        ]);

        $tenantId = (int) $this->tenantContext->id();
        /** @var User $user */
        $user = $request->user();

        try {
            $assoc = $this->lifecycle->associate(
                tenantId: $tenantId,
                userId: $user->id,
                fileId: $fileId,
                moduleCode: (string) $validated['module_code'],
                resourceType: (string) $validated['resource_type'],
                resourceId: (string) $validated['resource_id'],
            );
        } catch (FileAccessDeniedException $e) {
            return ApiResponse::error('FILE_ACCESS_DENIED', $e->getMessage(), 403);
        }

        return ApiResponse::success($assoc, 201);
    }

    public function share(Request $request, int $fileId): JsonResponse
    {
        $validated = $request->validate([
            'ttl_hours' => ['nullable', 'integer', 'min:1', 'max:168'],
            'max_downloads' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $tenantId = (int) $this->tenantContext->id();
        /** @var User $user */
        $user = $request->user();

        try {
            $result = $this->lifecycle->createShare(
                tenantId: $tenantId,
                userId: $user->id,
                fileId: $fileId,
                ttlHours: (int) ($validated['ttl_hours'] ?? 24),
                maxDownloads: isset($validated['max_downloads']) ? (int) $validated['max_downloads'] : null,
            );
        } catch (FileAccessDeniedException $e) {
            return ApiResponse::error('FILE_SHARE_DENIED', $e->getMessage(), 403);
        }

        return ApiResponse::success([
            'share_id' => $result['share']->id,
            'expires_at' => $result['share']->expires_at->toIso8601String(),
            'token' => $result['plain_token'],
        ], 201);
    }

    public function downloadShare(Request $request, string $token): Response|JsonResponse
    {
        try {
            $result = $this->lifecycle->downloadViaShare($token, $request->ip());
        } catch (FileAccessDeniedException $e) {
            return ApiResponse::error('FILE_SHARE_INVALID', $e->getMessage(), 403);
        }

        $file = $result['file'];
        $safeName = str_replace(['"', "\r", "\n"], '', $file->original_name);

        return response($result['plaintext'], 200, [
            'Content-Type' => $file->mime_type,
            'Content-Disposition' => 'attachment; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function revokeShare(Request $request, int $fileId, int $shareId): JsonResponse
    {
        $tenantId = (int) $this->tenantContext->id();
        /** @var User $user */
        $user = $request->user();

        try {
            $share = $this->lifecycle->revokeShare($tenantId, $user->id, $fileId, $shareId);
        } catch (FileAccessDeniedException $e) {
            return ApiResponse::error('FILE_ACCESS_DENIED', $e->getMessage(), 403);
        }

        return ApiResponse::success($share);
    }

    public function destroy(Request $request, int $fileId): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $tenantId = (int) $this->tenantContext->id();
        /** @var User $user */
        $user = $request->user();

        try {
            $deletion = $this->lifecycle->requestDeletion(
                tenantId: $tenantId,
                userId: $user->id,
                fileId: $fileId,
                reason: isset($validated['reason']) ? (string) $validated['reason'] : null,
                ipAddress: $request->ip(),
            );
        } catch (FileAccessDeniedException $e) {
            return ApiResponse::error('FILE_ACCESS_DENIED', $e->getMessage(), 403);
        } catch (FileSecurityException $e) {
            return ApiResponse::error('FILE_LEGAL_HOLD', $e->getMessage(), 409);
        }

        return ApiResponse::success($deletion);
    }
}
