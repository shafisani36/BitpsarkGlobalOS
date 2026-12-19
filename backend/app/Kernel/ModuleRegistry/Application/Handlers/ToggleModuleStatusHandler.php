<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Application\Handlers;

use App\Kernel\ModuleRegistry\Application\Commands\ToggleModuleStatusCommand;
use App\Kernel\ModuleRegistry\Application\DTOs\ModuleDTO;
use App\Kernel\ModuleRegistry\Domain\Contracts\ModuleRepositoryInterface;
use App\Kernel\ModuleRegistry\Domain\Events\ModuleStatusChanged;
use App\Kernel\ModuleRegistry\Domain\Exceptions\ModuleNotFoundException;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleName;
use Illuminate\Contracts\Events\Dispatcher;

final class ToggleModuleStatusHandler
{
    public function __construct(
        private readonly ModuleRepositoryInterface $repository,
        private readonly Dispatcher $events,
    ) {}

    public function handle(ToggleModuleStatusCommand $command): ModuleDTO
    {
        $name = new ModuleName($command->name);
        $module = $this->repository->findByName($name);

        if ($module === null) {
            throw ModuleNotFoundException::withName($name->value);
        }

        $command->enable ? $module->enable() : $module->disable();

        $saved = $this->repository->save($module);
        $this->events->dispatch(new ModuleStatusChanged($saved->name->value, $saved->status()->value));

        return ModuleDTO::fromEntity($saved);
    }
}
