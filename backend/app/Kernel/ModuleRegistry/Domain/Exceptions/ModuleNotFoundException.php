<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Domain\Exceptions;

use RuntimeException;

final class ModuleNotFoundException extends RuntimeException
{
    public static function withName(string $name): self
    {
        return new self("Module [{$name}] is not registered.");
    }
}
