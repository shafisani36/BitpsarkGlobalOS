<?php

namespace App\Modules\CRM\Domain\Customer\Events;

final readonly class CustomerCreated
{
    public function __construct(
        public int $customerId,
        public string $email,
    ) {}
}
