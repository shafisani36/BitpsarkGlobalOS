<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Infrastructure\Persistence\Mappers;

use App\Kernel\ModuleRegistry\Domain\Entities\Module;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleName;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleStatus;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleVersion;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleRecord;

final class ModuleMapper
{
    public function toEntity(ModuleRecord $record): Module
    {
        return new Module(
            id: $record->id,
            name: new ModuleName($record->name),
            version: new ModuleVersion($record->version),
            status: ModuleStatus::from($record->status),
            providerClass: $record->provider_class,
            dependencies: $record->dependencies ?? [],
            description: $record->description,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toPersistence(Module $module): array
    {
        return [
            'name' => $module->name->value,
            'version' => $module->version->value,
            'status' => $module->status()->value,
            'provider_class' => $module->providerClass,
            'dependencies' => $module->dependencies,
            'description' => $module->description,
        ];
    }
}
