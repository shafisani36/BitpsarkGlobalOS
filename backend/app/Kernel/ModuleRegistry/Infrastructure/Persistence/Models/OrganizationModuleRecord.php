<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $module_name
 * @property int|null $module_version_id
 * @property string $status
 * @property string $health_status
 * @property array<string, mixed>|null $settings
 * @property Carbon|null $activated_at
 * @property Carbon|null $installed_at
 * @property Carbon|null $enabled_at
 * @property Carbon|null $disabled_at
 * @property Carbon|null $suspended_at
 * @property Carbon|null $uninstalled_at
 * @property ModuleVersionRecord|null $version
 */
class OrganizationModuleRecord extends Model
{
    protected $table = 'organization_modules';

    protected $fillable = [
        'organization_id',
        'module_name',
        'module_version_id',
        'status',
        'health_status',
        'settings',
        'activated_at',
        'installed_at',
        'enabled_at',
        'disabled_at',
        'suspended_at',
        'uninstalled_at',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'activated_at' => 'datetime',
            'installed_at' => 'datetime',
            'enabled_at' => 'datetime',
            'disabled_at' => 'datetime',
            'suspended_at' => 'datetime',
            'uninstalled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ModuleVersionRecord, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(ModuleVersionRecord::class, 'module_version_id');
    }
}
