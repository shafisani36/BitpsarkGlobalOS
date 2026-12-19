<?php

declare(strict_types=1);

namespace App\Modules\CRM\Application\Customers\DTOs;

use App\Modules\CRM\Domain\Customer\Entities\Customer;

final readonly class CustomerDTO
{
    public function __construct(
        public ?int $id,
        public string $name,
        public string $email,
        public ?string $company,
        public string $status,
    ) {}

    public static function fromEntity(Customer $customer): self
    {
        return new self(
            id: $customer->id,
            name: $customer->name,
            email: $customer->email->value,
            company: $customer->company,
            status: $customer->status()->value,
        );
    }
}
