<?php

declare(strict_types=1);

namespace App\Kernel\Workflow\Application\Jobs;

use App\Kernel\Communication\Jobs\TenantAwareJob;
use App\Kernel\Workflow\Application\Services\WorkflowEngine;
use App\Kernel\Workflow\Infrastructure\Models\WorkflowInstance;

final class ExecuteWorkflowJob extends TenantAwareJob
{
    public function __construct(
        public readonly int $workflowInstanceId,
        ?int $tenantId,
    ) {
        parent::__construct($tenantId);
    }

    protected function execute(): void
    {
        $instance = WorkflowInstance::query()->find($this->workflowInstanceId);
        if ($instance === null) {
            return;
        }

        app(WorkflowEngine::class)->run($instance);
    }
}
