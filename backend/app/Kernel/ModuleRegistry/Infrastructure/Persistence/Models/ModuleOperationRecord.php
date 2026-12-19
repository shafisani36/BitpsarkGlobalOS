<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $module_name
 * @property string $operation_type
 * @property string|null $from_status
 * @property string $target_status
 * @property string $status
 * @property int $actor_user_id
 * @property string $idempotency_key
 * @property string|null $correlation_id
 * @property string|null $error_message
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 */
class ModuleOperationRecord extends Model
{
    protected $table = 'module_operations';

    protected $fillable = [
        'organization_id',
        'module_name',
        'operation_type',
        'from_status',
        'target_status',
        'status',
        'actor_user_id',
        'idempotency_key',
        'correlation_id',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return HasMany<ModuleOperationStepRecord, $this> */
    public function steps(): HasMany
    {
        return $this->hasMany(ModuleOperationStepRecord::class, 'operation_id');
    }
}
