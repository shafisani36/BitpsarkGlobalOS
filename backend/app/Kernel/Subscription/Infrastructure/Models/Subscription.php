<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Infrastructure\Models;

use App\Kernel\Subscription\Domain\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $plan_version_id
 * @property SubscriptionStatus $status
 * @property string $provider
 * @property string|null $external_subscription_id
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $grace_ends_at
 * @property Carbon|null $current_period_start
 * @property Carbon|null $current_period_end
 * @property Carbon|null $canceled_at
 * @property PlanVersion|null $planVersion
 */
class Subscription extends Model
{
    protected $fillable = [
        'organization_id',
        'plan_version_id',
        'status',
        'provider',
        'external_subscription_id',
        'trial_ends_at',
        'grace_ends_at',
        'current_period_start',
        'current_period_end',
        'canceled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'trial_ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'canceled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<PlanVersion, $this> */
    public function planVersion(): BelongsTo
    {
        return $this->belongsTo(PlanVersion::class);
    }
}
