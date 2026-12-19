<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $session_uuid
 * @property int $tenant_id
 * @property int $user_id
 * @property string $original_name
 * @property string $mime_type
 * @property int $expected_size_bytes
 * @property string $classification
 * @property string $status
 * @property int|null $file_id
 * @property Carbon $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class FileUploadSession extends Model
{
    protected $table = 'file_upload_sessions';

    protected $fillable = [
        'session_uuid',
        'tenant_id',
        'user_id',
        'original_name',
        'mime_type',
        'expected_size_bytes',
        'classification',
        'status',
        'file_id',
        'expires_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'user_id' => 'integer',
            'expected_size_bytes' => 'integer',
            'file_id' => 'integer',
            'expires_at' => 'datetime',
        ];
    }
}
