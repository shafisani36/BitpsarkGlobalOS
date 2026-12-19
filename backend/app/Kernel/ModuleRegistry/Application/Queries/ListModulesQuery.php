<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Application\Queries;

final readonly class ListModulesQuery
{
    public function __construct(
        public bool $onlyEnabled = false,
    ) {}
}
