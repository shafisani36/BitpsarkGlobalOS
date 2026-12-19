<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $module_version_id
 * @property string $dependency_code
 * @property string $type
 * @property string $version_constraint
 */
class ModuleDependencyRecord extends Model
{
    protected $table = 'module_dependencies';

    protected $fillable = [
        'module_version_id',
        'dependency_code',
        'type',
        'version_constraint',
    ];
}
