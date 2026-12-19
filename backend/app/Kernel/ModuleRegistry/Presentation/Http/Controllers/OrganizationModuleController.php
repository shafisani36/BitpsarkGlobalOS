<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Kernel\Authorization\Application\Services\RbacService;
use App\Kernel\ModuleRegistry\Application\Services\ModuleDependencyEngine;
use App\Kernel\ModuleRegistry\Application\Services\ModuleLifecycleService;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\OrganizationModuleRecord;
use App\Kernel\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class OrganizationModuleController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly RbacService $rbac,
        private readonly ModuleLifecycleService $lifecycle,
        private readonly ModuleDependencyEngine $dependencies,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'modules.view')) {
            return ApiResponse::error('FORBIDDEN', 'Permission modules.view is required.', 403);
        }

        $modules = OrganizationModuleRecord::query()
            ->with('version')
            ->where('organization_id', $orgId)
            ->orderBy('module_name')
            ->get();

        return ApiResponse::success($modules);
    }

    public function impact(Request $request, string $moduleName): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'modules.view')) {
            return ApiResponse::error('FORBIDDEN', 'Permission modules.view is required.', 403);
        }

        return ApiResponse::success([
            'module' => $moduleName,
            'active_dependents' => $this->dependencies->activeDependents($orgId, $moduleName),
        ]);
    }

    public function install(Request $request, string $moduleName): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'modules.install')) {
            return ApiResponse::error('FORBIDDEN', 'Permission modules.install is required.', 403);
        }

        $validated = $request->validate([
            'version' => ['nullable', 'string', 'max:50'],
        ]);

        try {
            $record = $this->lifecycle->install($orgId, $moduleName, $user->id, $validated['version'] ?? null);

            return ApiResponse::success($record, 201);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return ApiResponse::error('MODULE_LIFECYCLE_ERROR', $e->getMessage(), 422);
        }
    }

    public function enable(Request $request, string $moduleName): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'modules.enable')) {
            return ApiResponse::error('FORBIDDEN', 'Permission modules.enable is required.', 403);
        }

        try {
            $record = $this->lifecycle->enable($orgId, $moduleName, $user->id);

            return ApiResponse::success($record);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return ApiResponse::error('MODULE_LIFECYCLE_ERROR', $e->getMessage(), 422);
        }
    }

    public function disable(Request $request, string $moduleName): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'modules.disable')) {
            return ApiResponse::error('FORBIDDEN', 'Permission modules.disable is required.', 403);
        }

        try {
            $record = $this->lifecycle->disable($orgId, $moduleName, $user->id);

            return ApiResponse::success($record);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return ApiResponse::error('MODULE_LIFECYCLE_ERROR', $e->getMessage(), 422);
        }
    }

    public function uninstall(Request $request, string $moduleName): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'modules.uninstall')) {
            return ApiResponse::error('FORBIDDEN', 'Permission modules.uninstall is required.', 403);
        }

        try {
            $record = $this->lifecycle->uninstall($orgId, $moduleName, $user->id);

            return ApiResponse::success($record);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return ApiResponse::error('MODULE_LIFECYCLE_ERROR', $e->getMessage(), 422);
        }
    }
}
