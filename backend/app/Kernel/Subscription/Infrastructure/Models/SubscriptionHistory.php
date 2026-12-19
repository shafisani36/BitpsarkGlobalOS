<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $subscription_id
 * @property string|null $from_status
 * @property string $to_status
 * @property int $plan_version_id
 * @property int|null $actor_user_id
 * @property string|null $reason
 */
class SubscriptionHistory extends Model
{
    public $timestamps = false;

    protected $table = 'subscription_history';

    protected $fillable = [
        'subscription_id',
        'from_status',
        'to_status',
        'plan_version_id',
        'actor_user_id',
        'reason',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }
}
