<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $operation_id
 * @property string $step_code
 * @property string $status
 * @property int $attempts
 * @property string|null $error_message
 * @property Carbon|null $completed_at
 */
class ModuleOperationStepRecord extends Model
{
    protected $table = 'module_operation_steps';

    protected $fillable = [
        'operation_id',
        'step_code',
        'status',
        'attempts',
        'error_message',
        'completed_at',
    ];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }
}
