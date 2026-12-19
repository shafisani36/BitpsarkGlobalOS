<?php

declare(strict_types=1);

namespace App\Kernel\Entitlement\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $capability
 * @property string $type
 * @property string $value
 * @property int $granted_by_user_id
 * @property string|null $reason
 * @property Carbon|null $expires_at
 */
class OrganizationEntitlementOverride extends Model
{
    protected $fillable = [
        'organization_id',
        'capability',
        'type',
        'value',
        'granted_by_user_id',
        'reason',
        'expires_at',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
