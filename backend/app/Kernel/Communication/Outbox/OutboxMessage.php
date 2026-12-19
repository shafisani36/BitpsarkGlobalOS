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
        'tenant_id',
        'aggregate_type',
        'aggregate_id',
        'payload',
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
            'occurred_at' => 'datetime',
            'available_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }
}
