<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $metric
 * @property Carbon $period_start
 * @property Carbon $period_end
 * @property int $used
 * @property int $reserved
 */
class UsageAggregate extends Model
{
    protected $fillable = ['organization_id', 'metric', 'period_start', 'period_end', 'used', 'reserved'];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
        ];
    }
}
