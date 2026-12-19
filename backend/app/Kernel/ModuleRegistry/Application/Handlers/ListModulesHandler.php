<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Application\Handlers;

use App\Kernel\ModuleRegistry\Application\DTOs\ModuleDTO;
use App\Kernel\ModuleRegistry\Application\Queries\ListModulesQuery;
use App\Kernel\ModuleRegistry\Domain\Contracts\ModuleRepositoryInterface;

final class ListModulesHandler
{
    public function __construct(
        private readonly ModuleRepositoryInterface $repository,
    ) {}

    /**
     * @return ModuleDTO[]
     */
    public function handle(ListModulesQuery $query): array
    {
        $modules = $this->repository->all();

        if ($query->onlyEnabled) {
            $modules = array_values(array_filter(
                $modules,
                static fn ($module) => $module->isEnabled()
            ));
        }

        return array_map(
            static fn ($module) => ModuleDTO::fromEntity($module),
            $modules
        );
    }
}
