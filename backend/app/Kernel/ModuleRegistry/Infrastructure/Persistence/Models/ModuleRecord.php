<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $version
 * @property string $status
 * @property string|null $provider_class
 * @property array<int, string>|null $dependencies
 * @property string|null $description
 */
class ModuleRecord extends Model
{
    protected $table = 'modules';

    protected $fillable = [
        'name',
        'version',
        'status',
        'provider_class',
        'dependencies',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'dependencies' => 'array',
        ];
    }
}
