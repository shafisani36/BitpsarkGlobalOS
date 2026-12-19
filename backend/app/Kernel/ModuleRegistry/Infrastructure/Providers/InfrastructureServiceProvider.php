<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Infrastructure\Providers;

use App\Kernel\ModuleRegistry\Domain\Contracts\ModuleDiscoveryInterface;
use App\Kernel\ModuleRegistry\Domain\Contracts\ModuleRepositoryInterface;
use App\Kernel\ModuleRegistry\Infrastructure\Discovery\FilesystemModuleDiscovery;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Repositories\EloquentModuleRepository;
use Illuminate\Support\ServiceProvider;

final class InfrastructureServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ModuleRepositoryInterface::class, EloquentModuleRepository::class);

        $this->app->bind(ModuleDiscoveryInterface::class, function ($app) {
            return new FilesystemModuleDiscovery($app->basePath('app/Modules'));
        });
    }
}
