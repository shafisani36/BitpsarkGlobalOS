<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use RuntimeException;

abstract class DomainException extends RuntimeException
{
    public function errorCode(): string
    {
        return 'DOMAIN_ERROR';
    }
}
