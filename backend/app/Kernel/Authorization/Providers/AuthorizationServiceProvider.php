<?php

declare(strict_types=1);

namespace App\Kernel\Authorization\Providers;

use Illuminate\Support\ServiceProvider;

final class AuthorizationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Presentation/Http/Routes/api.php');
    }
}
