<?php

namespace App\Modules\HR\Providers;

use Illuminate\Support\ServiceProvider;

final class HRServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Presentation/Http/Routes/api.php');
    }
}
