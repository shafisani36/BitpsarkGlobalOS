<?php

declare(strict_types=1);

namespace App\Kernel\Workflow\Contracts;

use App\Kernel\Workflow\Infrastructure\Models\WorkflowInstance;
use App\Kernel\Workflow\Infrastructure\Models\WorkflowStep;

interface WorkflowStepHandlerInterface
{
    /**
     * @return array<string, mixed>
     */
    public function execute(WorkflowInstance $instance, WorkflowStep $step): array;

    public function compensate(WorkflowInstance $instance, WorkflowStep $step): void;
}
