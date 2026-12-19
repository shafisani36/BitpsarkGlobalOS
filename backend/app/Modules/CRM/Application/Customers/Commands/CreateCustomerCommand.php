<?php

declare(strict_types=1);

namespace App\Modules\CRM\Application\Customers\Commands;

final readonly class CreateCustomerCommand
{
    public function __construct(
        public string $name,
        public string $email,
        public ?string $company = null,
    ) {}
}
