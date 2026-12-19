<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $provider
 * @property string $external_event_id
 * @property string $event_type
 * @property int|null $organization_id
 * @property array<string, mixed> $payload
 * @property string $status
 * @property int $attempts
 * @property string|null $last_error
 * @property Carbon|null $processed_at
 */
class BillingEvent extends Model
{
    protected $fillable = [
        'provider',
        'external_event_id',
        'event_type',
        'organization_id',
        'payload',
        'status',
        'attempts',
        'last_error',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
