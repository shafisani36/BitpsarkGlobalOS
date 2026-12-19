<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Persistence\Models;

use App\Kernel\FileManagement\Domain\Enums\ScanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $file_id
 * @property int $version_number
 * @property string $storage_driver
 * @property string $storage_bucket
 * @property string $object_key
 * @property int $plaintext_size_bytes
 * @property int $ciphertext_size_bytes
 * @property string $checksum_sha256
 * @property string $encrypted_dek
 * @property string $encryption_iv
 * @property string $encryption_tag
 * @property string $encryption_algorithm
 * @property string $kms_key_id
 * @property ScanStatus $scan_status
 * @property bool $is_quarantined
 * @property int|null $created_by_user_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class FileVersion extends Model
{
    protected $table = 'file_versions';

    protected $fillable = [
        'tenant_id',
        'file_id',
        'version_number',
        'storage_driver',
        'storage_bucket',
        'object_key',
        'plaintext_size_bytes',
        'ciphertext_size_bytes',
        'checksum_sha256',
        'encrypted_dek',
        'encryption_iv',
        'encryption_tag',
        'encryption_algorithm',
        'kms_key_id',
        'scan_status',
        'is_quarantined',
        'created_by_user_id',
    ];

    protected $hidden = [
        'encrypted_dek',
        'encryption_iv',
        'encryption_tag',
        'object_key',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'file_id' => 'integer',
            'version_number' => 'integer',
            'plaintext_size_bytes' => 'integer',
            'ciphertext_size_bytes' => 'integer',
            'is_quarantined' => 'boolean',
            'created_by_user_id' => 'integer',
            'scan_status' => ScanStatus::class,
        ];
    }

    /**
     * @return BelongsTo<ManagedFile, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(ManagedFile::class, 'file_id');
    }
}
