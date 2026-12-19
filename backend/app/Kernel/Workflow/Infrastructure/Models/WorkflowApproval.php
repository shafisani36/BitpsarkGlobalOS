<?php

declare(strict_types=1);

namespace App\Kernel\Workflow\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $workflow_instance_id
 * @property int $workflow_step_id
 * @property string $required_permission
 * @property bool $prevent_self_approval
 * @property string $status
 * @property int|null $decided_by_user_id
 * @property string|null $decision_note
 * @property Carbon|null $expires_at
 * @property Carbon|null $decided_at
 */
class WorkflowApproval extends Model
{
    protected $fillable = [
        'organization_id',
        'workflow_instance_id',
        'workflow_step_id',
        'required_permission',
        'prevent_self_approval',
        'status',
        'decided_by_user_id',
        'decision_note',
        'expires_at',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'prevent_self_approval' => 'boolean',
            'expires_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }
}
