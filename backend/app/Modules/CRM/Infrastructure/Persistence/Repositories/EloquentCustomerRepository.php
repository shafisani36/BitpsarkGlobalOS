<?php

declare(strict_types=1);

namespace App\Modules\CRM\Infrastructure\Persistence\Repositories;

use App\Kernel\Tenancy\TenantContext;
use App\Modules\CRM\Domain\Customer\Entities\Customer;
use App\Modules\CRM\Infrastructure\Persistence\Mappers\CustomerMapper;
use App\Modules\CRM\Infrastructure\Persistence\Models\CustomerModel;
use App\Modules\CRM\Interfaces\Contracts\CustomerRepositoryInterface;

final class EloquentCustomerRepository implements CustomerRepositoryInterface
{
    public function __construct(
        private readonly CustomerMapper $mapper,
        private readonly TenantContext $tenantContext,
    ) {}

    public function all(): array
    {
        $tenantId = $this->requireTenantId();

        return CustomerModel::query()
            ->where('tenant_id', $tenantId)
            ->latest()
            ->get()
            ->map(fn (CustomerModel $model) => $this->mapper->toEntity($model))
            ->all();
    }

    public function findById(int $id): ?Customer
    {
        $tenantId = $this->requireTenantId();

        $model = CustomerModel::query()
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        return $model !== null ? $this->mapper->toEntity($model) : null;
    }

    public function save(Customer $customer): Customer
    {
        $tenantId = $this->requireTenantId();

        $model = CustomerModel::query()->updateOrCreate(
            ['tenant_id' => $tenantId, 'email' => $customer->email->value],
            array_merge($this->mapper->toPersistence($customer), ['tenant_id' => $tenantId])
        );

        return $this->mapper->toEntity($model);
    }

    private function requireTenantId(): int
    {
        $tenantId = $this->tenantContext->id();
        if ($tenantId === null) {
            throw new \RuntimeException('Tenant context is required for CRM customer persistence.');
        }

        return $tenantId;
    }
}
