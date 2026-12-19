<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Domain\Events;

final readonly class ModuleStatusChanged
{
    public function __construct(
        public string $name,
        public string $status,
    ) {}
}
