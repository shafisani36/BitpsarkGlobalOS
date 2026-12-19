<?php

declare(strict_types=1);

namespace App\Modules\CRM\Providers;

use App\Modules\CRM\Application\Services\CrmCustomerLookupService;
use App\Modules\CRM\Domain\Customer\Events\CustomerCreated;
use App\Modules\CRM\Infrastructure\Events\LogCustomerCreatedListener;
use App\Modules\CRM\Infrastructure\Persistence\Repositories\EloquentCustomerRepository;
use App\Modules\CRM\Interfaces\Contracts\CustomerLookupContract;
use App\Modules\CRM\Interfaces\Contracts\CustomerRepositoryInterface;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class CRMServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CustomerRepositoryInterface::class, EloquentCustomerRepository::class);
        $this->app->bind(CustomerLookupContract::class, CrmCustomerLookupService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadRoutesFrom(__DIR__.'/../Presentation/Http/Routes/api.php');

        Event::listen(CustomerCreated::class, LogCustomerCreatedListener::class);
    }
}
