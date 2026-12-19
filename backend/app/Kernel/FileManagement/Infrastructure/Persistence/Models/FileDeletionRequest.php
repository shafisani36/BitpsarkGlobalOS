<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $file_id
 * @property int|null $requested_by_user_id
 * @property string $status
 * @property string|null $reason
 * @property Carbon|null $scheduled_purge_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class FileDeletionRequest extends Model
{
    protected $table = 'file_deletion_requests';

    protected $fillable = [
        'tenant_id',
        'file_id',
        'requested_by_user_id',
        'status',
        'reason',
        'scheduled_purge_at',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'file_id' => 'integer',
            'requested_by_user_id' => 'integer',
            'scheduled_purge_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
