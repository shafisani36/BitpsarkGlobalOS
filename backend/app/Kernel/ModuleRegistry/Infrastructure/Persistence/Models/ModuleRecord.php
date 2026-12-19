<?php

namespace App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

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
