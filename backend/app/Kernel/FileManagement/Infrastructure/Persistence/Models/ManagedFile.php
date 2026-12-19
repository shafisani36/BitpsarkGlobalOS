<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Persistence\Models;

use App\Kernel\FileManagement\Domain\Enums\FileClassification;
use App\Kernel\FileManagement\Domain\Enums\FileStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property int $tenant_id
 * @property int|null $uploaded_by_user_id
 * @property string $original_name
 * @property string $mime_type
 * @property string $extension
 * @property int $size_bytes
 * @property FileClassification $classification
 * @property FileStatus $status
 * @property int|null $current_version_id
 * @property string|null $checksum_sha256
 * @property bool $legal_hold
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class ManagedFile extends Model
{
    use SoftDeletes;

    protected $table = 'files';

    protected $fillable = [
        'uuid',
        'tenant_id',
        'uploaded_by_user_id',
        'original_name',
        'mime_type',
        'extension',
        'size_bytes',
        'classification',
        'status',
        'current_version_id',
        'checksum_sha256',
        'legal_hold',
        'metadata',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'uploaded_by_user_id' => 'integer',
            'size_bytes' => 'integer',
            'current_version_id' => 'integer',
            'legal_hold' => 'boolean',
            'metadata' => 'array',
            'classification' => FileClassification::class,
            'status' => FileStatus::class,
        ];
    }

    /**
     * @return HasMany<FileVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(FileVersion::class, 'file_id');
    }

    /**
     * @return HasMany<FileResourceAssociation, $this>
     */
    public function associations(): HasMany
    {
        return $this->hasMany(FileResourceAssociation::class, 'file_id');
    }
}
