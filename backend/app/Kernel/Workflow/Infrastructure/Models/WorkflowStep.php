<?php

declare(strict_types=1);

namespace App\Kernel\Workflow\Infrastructure\Models;

use App\Kernel\Workflow\Domain\Enums\WorkflowStepStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $workflow_instance_id
 * @property int $step_order
 * @property string $step_key
 * @property string $handler_key
 * @property WorkflowStepStatus $status
 * @property int $attempts
 * @property string $idempotency_key
 * @property array<string, mixed>|null $input
 * @property array<string, mixed>|null $output
 * @property string|null $error_message
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 */
class WorkflowStep extends Model
{
    protected $fillable = [
        'workflow_instance_id',
        'step_order',
        'step_key',
        'handler_key',
        'status',
        'attempts',
        'idempotency_key',
        'input',
        'output',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => WorkflowStepStatus::class,
            'input' => 'array',
            'output' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
