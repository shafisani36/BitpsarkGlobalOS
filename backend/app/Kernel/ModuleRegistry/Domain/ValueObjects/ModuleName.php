<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class ModuleName
{
    public string $value;

    public function __construct(string $value)
    {
        $normalized = trim($value);
        if ($normalized === '' || ! preg_match('/^[a-z][a-z0-9\-_]*$/i', $normalized)) {
            throw new InvalidArgumentException("Invalid module name: {$value}");
        }

        $this->value = strtolower($normalized);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
