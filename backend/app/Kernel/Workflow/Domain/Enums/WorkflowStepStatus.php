<?php

declare(strict_types=1);

namespace App\Kernel\Workflow\Domain\Enums;

enum WorkflowStepStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case WaitingApproval = 'waiting_approval';
    case Completed = 'completed';
    case Failed = 'failed';
    case Compensated = 'compensated';
}
