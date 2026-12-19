<?php

namespace App\Modules\CRM\Domain\Customer\Exceptions;

use RuntimeException;

final class CustomerNotFoundException extends RuntimeException
{
    public static function withId(int $id): self
    {
        return new self("Customer [{$id}] was not found.");
    }
}
