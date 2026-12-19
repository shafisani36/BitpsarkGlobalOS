<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $module_name
 * @property string $check_type
 * @property string $status
 * @property array<string, mixed>|null $diagnostics
 * @property Carbon $checked_at
 */
class ModuleHealthCheckRecord extends Model
{
    public $timestamps = false;

    protected $table = 'module_health_checks';

    protected $fillable = [
        'organization_id',
        'module_name',
        'check_type',
        'status',
        'diagnostics',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'diagnostics' => 'array',
            'checked_at' => 'datetime',
        ];
    }
}
