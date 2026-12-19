<?php

declare(strict_types=1);

namespace App\Modules\CRM\Application\Services;

use App\Modules\CRM\Application\Customers\Commands\CreateCustomerCommand;
use App\Modules\CRM\Application\Customers\DTOs\CustomerDTO;
use App\Modules\CRM\Application\Customers\Handlers\CreateCustomerHandler;
use App\Modules\CRM\Application\Customers\Queries\GetCustomerQuery;
use App\Modules\CRM\Domain\Customer\Exceptions\CustomerNotFoundException;
use App\Modules\CRM\Interfaces\Contracts\CustomerRepositoryInterface;

final class CustomerService
{
    public function __construct(
        private readonly CustomerRepositoryInterface $repository,
        private readonly CreateCustomerHandler $createHandler,
    ) {}

    /**
     * @return CustomerDTO[]
     */
    public function list(): array
    {
        return array_map(
            static fn ($customer) => CustomerDTO::fromEntity($customer),
            $this->repository->all()
        );
    }

    public function find(GetCustomerQuery $query): CustomerDTO
    {
        $customer = $this->repository->findById($query->customerId);
        if ($customer === null) {
            throw CustomerNotFoundException::withId($query->customerId);
        }

        return CustomerDTO::fromEntity($customer);
    }

    public function create(CreateCustomerCommand $command): CustomerDTO
    {
        return $this->createHandler->handle($command);
    }
}
