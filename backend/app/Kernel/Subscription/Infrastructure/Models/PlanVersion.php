<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $plan_id
 * @property int $version
 * @property string $billing_interval
 * @property int $price_minor
 * @property string $currency
 * @property int $trial_days
 * @property bool $is_published
 */
class PlanVersion extends Model
{
    protected $fillable = [
        'plan_id',
        'version',
        'billing_interval',
        'price_minor',
        'currency',
        'trial_days',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return HasMany<PlanEntitlement, $this> */
    public function entitlements(): HasMany
    {
        return $this->hasMany(PlanEntitlement::class);
    }
}
