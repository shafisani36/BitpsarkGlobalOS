<?php

declare(strict_types=1);

namespace App\Kernel\Workflow\Infrastructure\Models;

use App\Kernel\Workflow\Domain\Enums\WorkflowState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property int $organization_id
 * @property int $workflow_definition_id
 * @property int $definition_version
 * @property string|null $business_key
 * @property WorkflowState $state
 * @property int $current_step_order
 * @property int|null $initiated_by_user_id
 * @property string|null $correlation_id
 * @property array<string, mixed>|null $context
 * @property string|null $failure_reason
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 */
class WorkflowInstance extends Model
{
    protected $fillable = [
        'uuid',
        'organization_id',
        'workflow_definition_id',
        'definition_version',
        'business_key',
        'state',
        'current_step_order',
        'initiated_by_user_id',
        'correlation_id',
        'context',
        'failure_reason',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'state' => WorkflowState::class,
            'context' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<WorkflowDefinition, $this> */
    public function definition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class, 'workflow_definition_id');
    }

    /** @return HasMany<WorkflowStep, $this> */
    public function steps(): HasMany
    {
        return $this->hasMany(WorkflowStep::class)->orderBy('step_order');
    }

    /** @return HasMany<WorkflowApproval, $this> */
    public function approvals(): HasMany
    {
        return $this->hasMany(WorkflowApproval::class);
    }
}
