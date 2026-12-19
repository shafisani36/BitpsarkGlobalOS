<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Providers;

use App\Kernel\ModuleRegistry\Infrastructure\Providers\InfrastructureServiceProvider;
use Illuminate\Support\ServiceProvider;

final class ModuleRegistryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(InfrastructureServiceProvider::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../Presentation/Http/Routes/api.php');
    }
}
