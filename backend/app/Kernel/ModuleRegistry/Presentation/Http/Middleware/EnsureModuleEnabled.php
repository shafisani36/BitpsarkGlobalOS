<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Presentation\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Kernel\Entitlement\Application\Services\EntitlementService;
use App\Kernel\ModuleRegistry\Domain\Contracts\ModuleRepositoryInterface;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleName;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\OrganizationModuleRecord;
use App\Kernel\Subscription\Infrastructure\Models\Subscription;
use App\Kernel\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureModuleEnabled
{
    public function __construct(
        private readonly ModuleRepositoryInterface $modules,
        private readonly TenantContext $tenantContext,
        private readonly EntitlementService $entitlements,
    ) {}

    public function handle(Request $request, Closure $next, string $moduleName): Response
    {
        $module = $this->modules->findByName(new ModuleName($moduleName));
        if ($module === null || ! $module->isEnabled()) {
            return ApiResponse::error('MODULE_DISABLED', "Module [{$moduleName}] is not enabled.", 403);
        }

        $tenantId = $this->tenantContext->id();
        if ($tenantId !== null) {
            $orgModule = OrganizationModuleRecord::query()
                ->where('organization_id', $tenantId)
                ->where('module_name', $module->name->value)
                ->first();

            if ($orgModule !== null && $orgModule->status !== 'enabled') {
                return ApiResponse::error('MODULE_NOT_ACTIVATED', "Module [{$moduleName}] is not active for this organization.", 403);
            }

            if (Subscription::query()->where('organization_id', $tenantId)->exists()) {
                if (! $this->entitlements->hasModule($tenantId, $module->name->value)) {
                    return ApiResponse::error('MODULE_NOT_ENTITLED', "Organization subscription does not include [{$moduleName}].", 403);
                }
            }
        }

        return $next($request);
    }
}
