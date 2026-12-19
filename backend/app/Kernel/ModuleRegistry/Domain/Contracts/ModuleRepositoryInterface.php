<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Domain\Contracts;

use App\Kernel\ModuleRegistry\Domain\Entities\Module;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleName;

interface ModuleRepositoryInterface
{
    /**
     * @return Module[]
     */
    public function all(): array;

    public function findByName(ModuleName $name): ?Module;

    public function save(Module $module): Module;

    public function delete(ModuleName $name): void;
}
