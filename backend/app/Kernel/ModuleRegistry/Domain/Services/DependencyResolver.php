<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Domain\Services;

use App\Kernel\ModuleRegistry\Domain\Contracts\ModuleRepositoryInterface;
use App\Kernel\ModuleRegistry\Domain\Entities\Module;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleName;

final class DependencyResolver
{
    public function __construct(
        private readonly ModuleRepositoryInterface $repository,
    ) {}

    /**
     * Check that all dependencies for a module exist and are enabled.
     *
     * @return string[] Missing or disabled dependency names.
     */
    public function unsatisfiedDependencies(Module $module): array
    {
        $unsatisfied = [];

        foreach ($module->dependencies as $dependencyName) {
            $dependency = $this->repository->findByName(new ModuleName($dependencyName));
            if ($dependency === null || ! $dependency->isEnabled()) {
                $unsatisfied[] = $dependencyName;
            }
        }

        return $unsatisfied;
    }
}
