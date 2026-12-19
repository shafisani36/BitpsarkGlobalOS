<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Application\Services;

use App\Kernel\Audit\AuditLogger;
use App\Kernel\Entitlement\Application\Services\EntitlementService;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\OrganizationModuleStatus;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleRecord;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleVersionRecord;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\OrganizationModuleRecord;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

final class ModuleLifecycleService
{
    public function __construct(
        private readonly ModuleDependencyEngine $dependencies,
        private readonly EntitlementService $entitlements,
        private readonly AuditLogger $audit,
    ) {}

    public function install(int $organizationId, string $moduleName, int $actorUserId, ?string $version = null): OrganizationModuleRecord
    {
        $org = Organization::query()->findOrFail($organizationId);
        if (! $org->status->allowsWrites()) {
            throw new RuntimeException('Organization must be active to install modules.');
        }

        $this->dependencies->resolveActivationPlan($organizationId, $moduleName, $version);

        return DB::transaction(function () use ($organizationId, $moduleName, $actorUserId, $version): OrganizationModuleRecord {
            $module = ModuleRecord::query()->where('name', $moduleName)->firstOrFail();
            $versionRecord = ModuleVersionRecord::query()
                ->where('module_id', $module->id)
                ->where('release_status', 'published')
                ->when($version !== null, fn ($q) => $q->where('version', $version), fn ($q) => $q->orderByDesc('id'))
                ->first();

            /** @var OrganizationModuleRecord $record */
            $record = OrganizationModuleRecord::query()
                ->where('organization_id', $organizationId)
                ->where('module_name', $moduleName)
                ->lockForUpdate()
                ->first() ?? new OrganizationModuleRecord([
                    'organization_id' => $organizationId,
                    'module_name' => $moduleName,
                    'status' => OrganizationModuleStatus::Available->value,
                ]);

            $current = OrganizationModuleStatus::from($record->status);
            if (! $current->canTransitionTo(OrganizationModuleStatus::Installed)) {
                throw new InvalidArgumentException("Cannot install module [{$moduleName}] from status [{$current->value}].");
            }

            $record->fill([
                'module_version_id' => $versionRecord?->id,
                'status' => OrganizationModuleStatus::Installed->value,
                'installed_at' => now(),
            ])->save();

            $this->audit->record('module.installed', $actorUserId, 'organization_module', (string) $record->id, [
                'organization_id' => $organizationId,
                'module' => $moduleName,
                'version' => $versionRecord?->version,
            ]);

            return $record;
        });
    }

    public function enable(int $organizationId, string $moduleName, int $actorUserId): OrganizationModuleRecord
    {
        $plan = $this->dependencies->resolveActivationPlan($organizationId, $moduleName);

        return DB::transaction(function () use ($organizationId, $moduleName, $actorUserId, $plan): OrganizationModuleRecord {
            // Ensure required dependencies are enabled first in topological order
            foreach ($plan as $depCode) {
                if ($depCode === $moduleName) {
                    continue;
                }
                $depRecord = OrganizationModuleRecord::query()
                    ->where('organization_id', $organizationId)
                    ->where('module_name', $depCode)
                    ->first();

                if ($depRecord === null || $depRecord->status !== OrganizationModuleStatus::Enabled->value) {
                    throw new RuntimeException("Required dependency [{$depCode}] must be enabled before enabling [{$moduleName}].");
                }
            }

            /** @var OrganizationModuleRecord $record */
            $record = OrganizationModuleRecord::query()
                ->where('organization_id', $organizationId)
                ->where('module_name', $moduleName)
                ->lockForUpdate()
                ->firstOrFail();

            $current = OrganizationModuleStatus::from($record->status);
            if (! $current->canTransitionTo(OrganizationModuleStatus::Enabled)) {
                throw new InvalidArgumentException("Cannot enable module [{$moduleName}] from status [{$current->value}].");
            }

            $record->fill([
                'status' => OrganizationModuleStatus::Enabled->value,
                'enabled_at' => now(),
                'activated_at' => now(),
            ])->save();

            $this->entitlements->invalidateCache($organizationId);
            $this->audit->record('module.enabled', $actorUserId, 'organization_module', (string) $record->id, [
                'organization_id' => $organizationId,
                'module' => $moduleName,
            ]);

            return $record;
        });
    }

    public function disable(int $organizationId, string $moduleName, int $actorUserId): OrganizationModuleRecord
    {
        $dependents = $this->dependencies->activeDependents($organizationId, $moduleName);
        if ($dependents !== []) {
            throw new RuntimeException('Cannot disable module; active dependents exist: '.implode(', ', $dependents));
        }

        return DB::transaction(function () use ($organizationId, $moduleName, $actorUserId): OrganizationModuleRecord {
            /** @var OrganizationModuleRecord $record */
            $record = OrganizationModuleRecord::query()
                ->where('organization_id', $organizationId)
                ->where('module_name', $moduleName)
                ->lockForUpdate()
                ->firstOrFail();

            $current = OrganizationModuleStatus::from($record->status);
            if (! $current->canTransitionTo(OrganizationModuleStatus::Disabled)) {
                throw new InvalidArgumentException("Cannot disable module [{$moduleName}] from status [{$current->value}].");
            }

            $record->fill([
                'status' => OrganizationModuleStatus::Disabled->value,
                'disabled_at' => now(),
            ])->save();

            $this->entitlements->invalidateCache($organizationId);
            $this->audit->record('module.disabled', $actorUserId, 'organization_module', (string) $record->id, [
                'organization_id' => $organizationId,
                'module' => $moduleName,
            ]);

            return $record;
        });
    }

    public function uninstall(int $organizationId, string $moduleName, int $actorUserId): OrganizationModuleRecord
    {
        $dependents = $this->dependencies->activeDependents($organizationId, $moduleName);
        if ($dependents !== []) {
            throw new RuntimeException('Cannot uninstall module; active dependents exist: '.implode(', ', $dependents));
        }

        return DB::transaction(function () use ($organizationId, $moduleName, $actorUserId): OrganizationModuleRecord {
            /** @var OrganizationModuleRecord $record */
            $record = OrganizationModuleRecord::query()
                ->where('organization_id', $organizationId)
                ->where('module_name', $moduleName)
                ->lockForUpdate()
                ->firstOrFail();

            $current = OrganizationModuleStatus::from($record->status);
            if (! $current->canTransitionTo(OrganizationModuleStatus::Uninstalled)) {
                throw new InvalidArgumentException("Cannot uninstall module [{$moduleName}] from status [{$current->value}].");
            }

            // Preserve tenant business data; only mark module uninstalled
            $record->fill([
                'status' => OrganizationModuleStatus::Uninstalled->value,
                'uninstalled_at' => now(),
            ])->save();

            $this->audit->record('module.uninstalled', $actorUserId, 'organization_module', (string) $record->id, [
                'organization_id' => $organizationId,
                'module' => $moduleName,
            ]);

            return $record;
        });
    }
}
