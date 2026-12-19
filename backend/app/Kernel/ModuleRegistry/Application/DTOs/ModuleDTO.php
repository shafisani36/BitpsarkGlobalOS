<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Application\DTOs;

use App\Kernel\ModuleRegistry\Domain\Entities\Module;

final readonly class ModuleDTO
{
    /**
     * @param  string[]  $dependencies
     */
    public function __construct(
        public ?int $id,
        public string $name,
        public string $version,
        public string $status,
        public ?string $providerClass,
        public array $dependencies,
        public ?string $description,
    ) {}

    public static function fromEntity(Module $module): self
    {
        return new self(
            id: $module->id,
            name: $module->name->value,
            version: $module->version->value,
            status: $module->status()->value,
            providerClass: $module->providerClass,
            dependencies: $module->dependencies,
            description: $module->description,
        );
    }
}
