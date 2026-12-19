<?php

declare(strict_types=1);

namespace App\Kernel\Workflow\Domain\Enums;

enum WorkflowState: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Waiting = 'waiting';
    case Completed = 'completed';
    case Failed = 'failed';
    case Compensating = 'compensating';
    case Compensated = 'compensated';
    case Cancelled = 'cancelled';
    case NeedsAttention = 'needs_attention';

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Pending => in_array($target, [self::Running, self::Cancelled], true),
            self::Running => in_array($target, [self::Waiting, self::Completed, self::Failed, self::Compensating, self::Cancelled], true),
            self::Waiting => in_array($target, [self::Running, self::Failed, self::Compensating, self::Cancelled], true),
            self::Compensating => in_array($target, [self::Compensated, self::NeedsAttention], true),
            self::Failed => in_array($target, [self::Running, self::Compensating, self::NeedsAttention], true),
            self::Completed, self::Compensated, self::Cancelled, self::NeedsAttention => false,
        };
    }
}
