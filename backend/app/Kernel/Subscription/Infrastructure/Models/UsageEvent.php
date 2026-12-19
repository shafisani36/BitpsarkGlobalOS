<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $metric
 * @property string $idempotency_key
 * @property int $amount
 * @property string $status
 */
class UsageEvent extends Model
{
    protected $fillable = ['organization_id', 'metric', 'idempotency_key', 'amount', 'status', 'occurred_at'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }
}
