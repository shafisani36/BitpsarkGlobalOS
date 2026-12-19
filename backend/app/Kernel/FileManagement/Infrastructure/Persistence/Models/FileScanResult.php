<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $file_version_id
 * @property string $scanner
 * @property string $status
 * @property string|null $engine_version
 * @property string|null $threat_name
 * @property array<string, mixed>|null $details
 * @property Carbon $scanned_at
 */
final class FileScanResult extends Model
{
    protected $table = 'file_scan_results';

    protected $fillable = [
        'tenant_id',
        'file_version_id',
        'scanner',
        'status',
        'engine_version',
        'threat_name',
        'details',
        'scanned_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tenant_id' => 'integer',
            'file_version_id' => 'integer',
            'details' => 'array',
            'scanned_at' => 'datetime',
        ];
    }
}
