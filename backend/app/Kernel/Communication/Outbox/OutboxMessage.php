<?php

declare(strict_types=1);

namespace App\Kernel\Communication\Outbox;

use Illuminate\Database\Eloquent\Model;

class OutboxMessage extends Model
{
    protected $table = 'outbox_messages';

    protected $fillable = [
        'event_id',
        'event_name',
        'event_version',
        'producer',
        'tenant_id',
        'aggregate_type',
        'aggregate_id',
        'correlation_id',
        'causation_id',
        'payload',
        'metadata',
        'occurred_at',
        'available_at',
        'published_at',
        'attempts',
        'status',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'metadata' => 'array',
            'occurred_at' => 'datetime',
            'available_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
