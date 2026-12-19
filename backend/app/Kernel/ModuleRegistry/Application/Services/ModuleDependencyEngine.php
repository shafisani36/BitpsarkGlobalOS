<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Application\Services;

use App\Kernel\Entitlement\Application\Services\EntitlementService;
use App\Kernel\ModuleRegistry\Domain\Services\SemverMatcher;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleRecord;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleVersionRecord;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\OrganizationModuleRecord;
use InvalidArgumentException;
use RuntimeException;

final class ModuleDependencyEngine
{
    public function __construct(
        private readonly EntitlementService $entitlements,
    ) {}

    /**
     * Resolve topological activation order (dependencies first, target last) and verify entitlements/versions.
     *
     * @return string[]
     */
    public function resolveActivationPlan(int $organizationId, string $moduleCode, ?string $targetVersion = null): array
    {
        $visiting = [];
        $visited = [];
        $order = [];

        $visit = function (string $code, ?string $constraint) use (&$visit, &$visiting, &$visited, &$order, $organizationId, $moduleCode, $targetVersion): void {
            if (isset($visiting[$code])) {
                throw new InvalidArgumentException("Circular module dependency detected involving [{$code}].");
            }
            if (isset($visited[$code])) {
                return;
            }

            $module = ModuleRecord::query()->where('name', $code)->first();
            if ($module === null) {
                throw new RuntimeException("Required module [{$code}] is not registered.");
            }

            $versionQuery = ModuleVersionRecord::query()
                ->with('dependencies')
                ->where('module_id', $module->id)
                ->where('release_status', 'published');

            if ($code === $moduleCode && $targetVersion !== null) {
                $versionQuery->where('version', $targetVersion);
            } else {
                $versionQuery->orderByDesc('id');
            }

            $versionRecord = $versionQuery->first();
            if ($versionRecord !== null && $constraint !== null && ! SemverMatcher::satisfies($versionRecord->version, $constraint)) {
                throw new RuntimeException("Module [{$code}] version [{$versionRecord->version}] does not satisfy [{$constraint}].");
            }

            if (! $this->entitlements->hasModule($organizationId, $code)) {
                throw new RuntimeException("Organization [{$organizationId}] is not entitled to required module [{$code}].");
            }

            $visiting[$code] = true;

            if ($versionRecord !== null) {
                foreach ($versionRecord->dependencies as $dep) {
                    if ($dep->type === 'required') {
                        $visit($dep->dependency_code, $dep->version_constraint);
                    }
                }
            }

            unset($visiting[$code]);
            $visited[$code] = true;
            $order[] = $code;
        };

        $visit($moduleCode, null);

        return $order;
    }

    /**
     * Find active organization modules that require $moduleCode.
     *
     * @return string[]
     */
    public function activeDependents(int $organizationId, string $moduleCode): array
    {
        $activeModules = OrganizationModuleRecord::query()
            ->with('version.dependencies')
            ->where('organization_id', $organizationId)
            ->where('status', 'enabled')
            ->where('module_name', '!=', $moduleCode)
            ->get();

        $dependents = [];
        foreach ($activeModules as $orgModule) {
            $deps = $orgModule->version !== null ? $orgModule->version->dependencies : [];
            foreach ($deps as $dep) {
                if ($dep->type === 'required' && $dep->dependency_code === $moduleCode) {
                    $dependents[] = $orgModule->module_name;
                    break;
                }
            }
        }

        return $dependents;
    }
}
