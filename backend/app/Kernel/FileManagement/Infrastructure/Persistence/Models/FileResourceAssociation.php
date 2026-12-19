<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $file_id
 * @property string $module_code
 * @property string $resource_type
 * @property string $resource_id
 * @property int|null $linked_by_user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class FileResourceAssociation extends Model
{
    protected $table = 'file_resource_associations';

    protected $fillable = [
        'tenant_id',
        'file_id',
        'module_code',
        'resource_type',
        'resource_id',
        'linked_by_user_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'file_id' => 'integer',
            'linked_by_user_id' => 'integer',
        ];
    }
}
