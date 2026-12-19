<?php

declare(strict_types=1);

namespace App\Kernel\Communication\Providers;

use App\Kernel\Communication\Outbox\DispatchOutboxCommand;
use App\Kernel\Communication\Outbox\ReplayOutboxCommand;
use Illuminate\Support\ServiceProvider;

final class CommunicationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                DispatchOutboxCommand::class,
                ReplayOutboxCommand::class,
            ]);
        }
    }
}
