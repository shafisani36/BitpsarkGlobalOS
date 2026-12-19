<?php

declare(strict_types=1);

namespace App\Modules\CRM\Domain\Customer\ValueObjects;

use InvalidArgumentException;

final readonly class EmailAddress
{
    public string $value;

    public function __construct(string $value)
    {
        $normalized = strtolower(trim($value));
        if (! filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException("Invalid customer email address: {$value}");
        }

        $this->value = $normalized;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
