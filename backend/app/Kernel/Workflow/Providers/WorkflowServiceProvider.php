<?php

declare(strict_types=1);

namespace App\Kernel\Workflow\Providers;

use App\Kernel\Workflow\Application\Services\WorkflowEngine;
use Illuminate\Support\ServiceProvider;

final class WorkflowServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(WorkflowEngine::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../Presentation/Http/Routes/api.php');
    }
}
