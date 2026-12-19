<?php

declare(strict_types=1);

namespace App\Kernel\Audit;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'audit_logs';

    protected $fillable = [
        'request_id',
        'tenant_id',
        'actor_user_id',
        'event',
        'target_type',
        'target_id',
        'ip_address',
        'metadata',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): void {
            throw new RuntimeException('Audit logs are immutable and cannot be modified.');
        });

        static::deleting(static function (): void {
            throw new RuntimeException('Audit logs are immutable and cannot be deleted.');
        });
    }
}
