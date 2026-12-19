<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $plan_version_id
 * @property string $capability
 * @property string $type
 * @property string $value
 */
class PlanEntitlement extends Model
{
    protected $fillable = ['plan_version_id', 'capability', 'type', 'value'];

    /** @return BelongsTo<PlanVersion, $this> */
    public function planVersion(): BelongsTo
    {
        return $this->belongsTo(PlanVersion::class);
    }
}
