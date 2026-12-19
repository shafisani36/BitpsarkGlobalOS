<?php

declare(strict_types=1);

namespace App\Modules\CRM\Interfaces\Contracts;

use App\Modules\CRM\Domain\Customer\Entities\Customer;

interface CustomerRepositoryInterface
{
    /**
     * @return Customer[]
     */
    public function all(): array;

    public function findById(int $id): ?Customer;

    public function save(Customer $customer): Customer;
}
