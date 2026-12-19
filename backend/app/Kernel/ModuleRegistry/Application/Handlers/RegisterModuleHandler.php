<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Application\Handlers;

use App\Kernel\ModuleRegistry\Application\Commands\RegisterModuleCommand;
use App\Kernel\ModuleRegistry\Application\DTOs\ModuleDTO;
use App\Kernel\ModuleRegistry\Domain\Contracts\ModuleRepositoryInterface;
use App\Kernel\ModuleRegistry\Domain\Entities\Module;
use App\Kernel\ModuleRegistry\Domain\Events\ModuleRegistered;
use App\Kernel\ModuleRegistry\Domain\Exceptions\ModuleAlreadyRegisteredException;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleName;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleStatus;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleVersion;
use Illuminate\Contracts\Events\Dispatcher;

final class RegisterModuleHandler
{
    public function __construct(
        private readonly ModuleRepositoryInterface $repository,
        private readonly Dispatcher $events,
    ) {}

    public function handle(RegisterModuleCommand $command): ModuleDTO
    {
        $name = new ModuleName($command->name);

        if ($this->repository->findByName($name) !== null) {
            throw ModuleAlreadyRegisteredException::withName($name->value);
        }

        $module = new Module(
            id: null,
            name: $name,
            version: new ModuleVersion($command->version),
            status: $command->enabled ? ModuleStatus::Enabled : ModuleStatus::Disabled,
            providerClass: $command->providerClass,
            dependencies: $command->dependencies,
            description: $command->description,
        );

        $saved = $this->repository->save($module);
        $this->events->dispatch(new ModuleRegistered($saved->name->value, $saved->version->value));

        return ModuleDTO::fromEntity($saved);
    }
}
