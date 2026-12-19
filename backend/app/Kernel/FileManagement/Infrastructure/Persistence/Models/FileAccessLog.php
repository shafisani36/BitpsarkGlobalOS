<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int|null $file_id
 * @property int|null $file_version_id
 * @property int|null $actor_user_id
 * @property string $action
 * @property string $outcome
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property array<string, mixed>|null $metadata
 * @property Carbon $created_at
 */
final class FileAccessLog extends Model
{
    public $timestamps = false;

    protected $table = 'file_access_logs';

    protected $fillable = [
        'tenant_id',
        'file_id',
        'file_version_id',
        'actor_user_id',
        'action',
        'outcome',
        'ip_address',
        'user_agent',
        'metadata',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'file_id' => 'integer',
            'file_version_id' => 'integer',
            'actor_user_id' => 'integer',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
