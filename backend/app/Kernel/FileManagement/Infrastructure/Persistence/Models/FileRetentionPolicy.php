<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $classification
 * @property int $retention_days
 * @property bool $auto_purge
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class FileRetentionPolicy extends Model
{
    protected $table = 'file_retention_policies';

    protected $fillable = [
        'tenant_id',
        'classification',
        'retention_days',
        'auto_purge',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'retention_days' => 'integer',
            'auto_purge' => 'boolean',
        ];
    }
}
