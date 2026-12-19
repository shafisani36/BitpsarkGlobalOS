<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $file_id
 * @property int|null $created_by_user_id
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property int|null $max_downloads
 * @property int $download_count
 * @property Carbon|null $revoked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class FileShare extends Model
{
    protected $table = 'file_shares';

    protected $fillable = [
        'tenant_id',
        'file_id',
        'created_by_user_id',
        'token_hash',
        'expires_at',
        'max_downloads',
        'download_count',
        'revoked_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'file_id' => 'integer',
            'created_by_user_id' => 'integer',
            'expires_at' => 'datetime',
            'max_downloads' => 'integer',
            'download_count' => 'integer',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ManagedFile, $this>
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(ManagedFile::class, 'file_id');
    }

    public function isValidNow(): bool
    {
        if ($this->revoked_at !== null || $this->expires_at->isPast()) {
            return false;
        }

        if ($this->max_downloads !== null && $this->download_count >= $this->max_downloads) {
            return false;
        }

        return true;
    }
}
