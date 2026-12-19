<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Infrastructure\Persistence\Repositories;

use App\Kernel\ModuleRegistry\Domain\Contracts\ModuleRepositoryInterface;
use App\Kernel\ModuleRegistry\Domain\Entities\Module;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleName;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Mappers\ModuleMapper;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleRecord;

final class EloquentModuleRepository implements ModuleRepositoryInterface
{
    public function __construct(
        private readonly ModuleMapper $mapper,
    ) {}

    public function all(): array
    {
        return ModuleRecord::query()
            ->orderBy('name')
            ->get()
            ->map(fn (ModuleRecord $record) => $this->mapper->toEntity($record))
            ->all();
    }

    public function findByName(ModuleName $name): ?Module
    {
        $record = ModuleRecord::query()
            ->where('name', $name->value)
            ->first();

        return $record !== null ? $this->mapper->toEntity($record) : null;
    }

    public function save(Module $module): Module
    {
        $record = ModuleRecord::query()->updateOrCreate(
            ['name' => $module->name->value],
            $this->mapper->toPersistence($module)
        );

        return $this->mapper->toEntity($record);
    }

    public function delete(ModuleName $name): void
    {
        ModuleRecord::query()
            ->where('name', $name->value)
            ->delete();
    }
}
