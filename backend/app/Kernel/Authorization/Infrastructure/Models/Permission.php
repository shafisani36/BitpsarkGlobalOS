<?php

declare(strict_types=1);

namespace App\Kernel\Authorization\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $module
 * @property string|null $description
 */
class Permission extends Model
{
    protected $fillable = [
        'name',
        'module',
        'description',
    ];
}
