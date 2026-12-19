<?php

declare(strict_types=1);

namespace App\Modules\CRM\Domain\Customer\Events;

final readonly class CustomerCreated
{
    public function __construct(
        public int $customerId,
        public string $email,
    ) {}
}
