<?php

declare(strict_types=1);

namespace App\Kernel\Workflow\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $key
 * @property int $version
 * @property string $name
 * @property string|null $description
 * @property array<int, array<string, mixed>> $steps
 * @property bool $is_active
 */
class WorkflowDefinition extends Model
{
    protected $fillable = ['key', 'version', 'name', 'description', 'steps', 'is_active'];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
