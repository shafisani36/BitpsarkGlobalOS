<?php

namespace App\Modules\CRM\Application\Customers\Queries;

final readonly class GetCustomerQuery
{
    public function __construct(
        public int $customerId,
    ) {}
}
