<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Application\Jobs;

use App\Kernel\Communication\Jobs\TenantAwareJob;
use App\Kernel\ModuleRegistry\Application\Services\ModuleLifecycleService;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleOperationRecord;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleOperationStepRecord;

final class ExecuteModuleOperationJob extends TenantAwareJob
{
    public function __construct(
        public readonly int $operationId,
        ?int $tenantId,
    ) {
        parent::__construct($tenantId);
    }

    protected function execute(): void
    {
        $operation = ModuleOperationRecord::query()->find($this->operationId);
        if ($operation === null || $operation->status === 'completed') {
            return;
        }

        $operation->update(['status' => 'running', 'started_at' => now()]);

        $step = ModuleOperationStepRecord::query()->firstOrCreate(
            ['operation_id' => $operation->id, 'step_code' => "execute_{$operation->operation_type}"],
            ['status' => 'pending', 'attempts' => 0]
        );

        try {
            $step->increment('attempts');
            $service = app(ModuleLifecycleService::class);

            match ($operation->operation_type) {
                'install' => $service->install($operation->organization_id, $operation->module_name, $operation->actor_user_id),
                'enable' => $service->enable($operation->organization_id, $operation->module_name, $operation->actor_user_id),
                'disable' => $service->disable($operation->organization_id, $operation->module_name, $operation->actor_user_id),
                'uninstall' => $service->uninstall($operation->organization_id, $operation->module_name, $operation->actor_user_id),
                default => null,
            };

            $step->update(['status' => 'completed', 'completed_at' => now()]);
            $operation->update(['status' => 'completed', 'completed_at' => now()]);
        } catch (\Throwable $e) {
            $step->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
            $operation->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
            throw $e;
        }
    }
}
