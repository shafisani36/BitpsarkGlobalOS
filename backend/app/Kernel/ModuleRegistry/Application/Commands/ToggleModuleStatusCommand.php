<?php

namespace App\Kernel\ModuleRegistry\Application\Commands;

final readonly class ToggleModuleStatusCommand
{
    public function __construct(
        public string $name,
        public bool $enable,
    ) {}
}
