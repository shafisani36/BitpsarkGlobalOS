<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $module_id
 * @property string $version
 * @property string $release_status
 * @property string $platform_constraint
 * @property array<string, mixed>|null $manifest
 */
class ModuleVersionRecord extends Model
{
    protected $table = 'module_versions';

    protected $fillable = [
        'module_id',
        'version',
        'release_status',
        'platform_constraint',
        'manifest',
    ];

    protected function casts(): array
    {
        return ['manifest' => 'array'];
    }

    /** @return BelongsTo<ModuleRecord, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(ModuleRecord::class, 'module_id');
    }

    /** @return HasMany<ModuleDependencyRecord, $this> */
    public function dependencies(): HasMany
    {
        return $this->hasMany(ModuleDependencyRecord::class, 'module_version_id');
    }
}
