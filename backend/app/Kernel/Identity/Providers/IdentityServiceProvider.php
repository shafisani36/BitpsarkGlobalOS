<?php

declare(strict_types=1);

namespace App\Kernel\Identity\Providers;

use App\Kernel\Tenancy\TenantContext;
use Illuminate\Support\ServiceProvider;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class, static fn () => new TenantContext());
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Presentation/Http/Routes/api.php');
    }
}
