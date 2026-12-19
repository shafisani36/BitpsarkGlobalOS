<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationModuleRecord extends Model
{
    protected $table = 'organization_modules';

    protected $fillable = [
        'organization_id',
        'module_name',
        'status',
        'settings',
        'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'activated_at' => 'datetime',
        ];
    }
}
