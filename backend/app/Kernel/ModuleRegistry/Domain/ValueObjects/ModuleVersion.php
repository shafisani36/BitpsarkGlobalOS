<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class ModuleVersion
{
    public string $value;

    public function __construct(string $value)
    {
        $trimmed = trim($value);
        if (! preg_match('/^\d+\.\d+\.\d+(-[a-z0-9.\-]+)?$/i', $trimmed)) {
            throw new InvalidArgumentException("Invalid semantic version: {$value}");
        }

        $this->value = $trimmed;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
