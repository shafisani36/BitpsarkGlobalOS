<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Tests\Integration;

use App\Kernel\ModuleRegistry\Domain\Contracts\ModuleRepositoryInterface;
use App\Kernel\ModuleRegistry\Domain\Entities\Module;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleName;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleStatus;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentModuleRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_persists_and_retrieves_module_entity(): void
    {
        $repository = $this->app->make(ModuleRepositoryInterface::class);

        $saved = $repository->save(new Module(
            id: null,
            name: new ModuleName('notifications'),
            version: new ModuleVersion('0.1.0'),
            status: ModuleStatus::Enabled,
            dependencies: ['core'],
        ));

        $this->assertNotNull($saved->id);

        $found = $repository->findByName(new ModuleName('notifications'));
        $this->assertNotNull($found);
        $this->assertSame(['core'], $found->dependencies);
    }
}
