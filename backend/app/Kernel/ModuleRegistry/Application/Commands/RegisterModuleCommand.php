<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Application\Commands;

final readonly class RegisterModuleCommand
{
    /**
     * @param  string[]  $dependencies
     */
    public function __construct(
        public string $name,
        public string $version,
        public bool $enabled = true,
        public ?string $providerClass = null,
        public array $dependencies = [],
        public ?string $description = null,
    ) {}
}
