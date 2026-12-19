<?php

declare(strict_types=1);

namespace App\Modules\CRM\Application\Customers\Handlers;

use App\Modules\CRM\Application\Customers\Commands\CreateCustomerCommand;
use App\Modules\CRM\Application\Customers\DTOs\CustomerDTO;
use App\Modules\CRM\Domain\Customer\Entities\Customer;
use App\Modules\CRM\Domain\Customer\Events\CustomerCreated;
use App\Modules\CRM\Domain\Customer\ValueObjects\EmailAddress;
use App\Modules\CRM\Interfaces\Contracts\CustomerRepositoryInterface;
use Illuminate\Contracts\Events\Dispatcher;

final class CreateCustomerHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $repository,
        private readonly Dispatcher $events,
    ) {}

    public function handle(CreateCustomerCommand $command): CustomerDTO
    {
        $customer = new Customer(
            id: null,
            name: $command->name,
            email: new EmailAddress($command->email),
            company: $command->company,
        );

        $saved = $this->repository->save($customer);
        $this->events->dispatch(new CustomerCreated((int) $saved->id, $saved->email->value));

        return CustomerDTO::fromEntity($saved);
    }
}
