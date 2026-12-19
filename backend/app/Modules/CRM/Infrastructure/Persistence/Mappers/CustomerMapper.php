<?php

declare(strict_types=1);

namespace App\Modules\CRM\Infrastructure\Persistence\Mappers;

use App\Modules\CRM\Domain\Customer\Entities\Customer;
use App\Modules\CRM\Domain\Customer\ValueObjects\CustomerStatus;
use App\Modules\CRM\Domain\Customer\ValueObjects\EmailAddress;
use App\Modules\CRM\Infrastructure\Persistence\Models\CustomerModel;

final class CustomerMapper
{
    public function toEntity(CustomerModel $model): Customer
    {
        return new Customer(
            id: $model->id,
            name: $model->name,
            email: new EmailAddress($model->email),
            company: $model->company,
            status: CustomerStatus::from($model->status),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistence(Customer $customer): array
    {
        return [
            'name' => $customer->name,
            'email' => $customer->email->value,
            'company' => $customer->company,
            'status' => $customer->status()->value,
        ];
    }
}
