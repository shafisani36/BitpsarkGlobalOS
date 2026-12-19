<?php

namespace App\Kernel\ModuleRegistry\Application\Queries;

final readonly class GetModuleByNameQuery
{
    public function __construct(
        public string $name,
    ) {}
}
