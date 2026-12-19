<?php

declare(strict_types=1);

namespace App\Kernel\Tenancy\Concerns;

use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::creating(function (Model $model): void {
            if ($model->getAttribute('tenant_id') === null) {
                $tenantId = app(TenantContext::class)->id();
                if ($tenantId === null) {
                    throw new \RuntimeException('Cannot create tenant-owned model without an active TenantContext.');
                }
                $model->setAttribute('tenant_id', $tenantId);
            }
        });
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $resolvedId = $tenantId ?? app(TenantContext::class)->id();
        if ($resolvedId === null) {
            throw new \RuntimeException('Cannot query tenant-owned model without an active TenantContext.');
        }

        return $query->where($this->getTable().'.tenant_id', $resolvedId);
    }

    /** @return BelongsTo<Organization, $this> */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'tenant_id');
    }
}
