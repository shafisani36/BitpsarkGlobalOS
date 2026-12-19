<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Application\Queries;

final readonly class GetModuleByNameQuery
{
    public function __construct(
        public string $name,
    ) {}
}
