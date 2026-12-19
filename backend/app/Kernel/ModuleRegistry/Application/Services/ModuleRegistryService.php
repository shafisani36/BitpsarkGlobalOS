<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Application\Services;

use App\Kernel\ModuleRegistry\Application\Commands\RegisterModuleCommand;
use App\Kernel\ModuleRegistry\Application\Commands\ToggleModuleStatusCommand;
use App\Kernel\ModuleRegistry\Application\DTOs\ModuleDTO;
use App\Kernel\ModuleRegistry\Application\Handlers\ListModulesHandler;
use App\Kernel\ModuleRegistry\Application\Handlers\RegisterModuleHandler;
use App\Kernel\ModuleRegistry\Application\Handlers\ToggleModuleStatusHandler;
use App\Kernel\ModuleRegistry\Application\Queries\GetModuleByNameQuery;
use App\Kernel\ModuleRegistry\Application\Queries\ListModulesQuery;
use App\Kernel\ModuleRegistry\Domain\Contracts\ModuleDiscoveryInterface;
use App\Kernel\ModuleRegistry\Domain\Contracts\ModuleRepositoryInterface;
use App\Kernel\ModuleRegistry\Domain\Exceptions\ModuleNotFoundException;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleName;

final class ModuleRegistryService
{
    public function __construct(
        private readonly ModuleRepositoryInterface $repository,
        private readonly ModuleDiscoveryInterface $discovery,
        private readonly RegisterModuleHandler $registerHandler,
        private readonly ToggleModuleStatusHandler $toggleHandler,
        private readonly ListModulesHandler $listHandler,
    ) {}

    /**
     * @return ModuleDTO[]
     */
    public function list(bool $onlyEnabled = false): array
    {
        return $this->listHandler->handle(new ListModulesQuery($onlyEnabled));
    }

    public function get(GetModuleByNameQuery $query): ModuleDTO
    {
        $module = $this->repository->findByName(new ModuleName($query->name));

        if ($module === null) {
            throw ModuleNotFoundException::withName($query->name);
        }

        return ModuleDTO::fromEntity($module);
    }

    public function register(RegisterModuleCommand $command): ModuleDTO
    {
        return $this->registerHandler->handle($command);
    }

    public function toggle(ToggleModuleStatusCommand $command): ModuleDTO
    {
        return $this->toggleHandler->handle($command);
    }

    /**
     * Synchronize filesystem-discovered modules into the registry.
     *
     * @return ModuleDTO[]
     */
    public function syncDiscovered(): array
    {
        $registered = [];

        foreach ($this->discovery->discover() as $manifest) {
            $name = new ModuleName($manifest['name']);
            if ($this->repository->findByName($name) !== null) {
                continue;
            }

            $registered[] = $this->registerHandler->handle(new RegisterModuleCommand(
                name: $manifest['name'],
                version: $manifest['version'],
                enabled: true,
                providerClass: $manifest['provider'] ?? null,
                dependencies: $manifest['dependencies'] ?? [],
                description: $manifest['description'] ?? null,
            ));
        }

        return $registered;
    }
}
