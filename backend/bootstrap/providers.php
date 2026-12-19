<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Kernel\Identity\Providers\IdentityServiceProvider::class,
    App\Kernel\ModuleRegistry\Providers\ModuleRegistryServiceProvider::class,
    App\Kernel\Communication\Providers\CommunicationServiceProvider::class,
    App\Modules\CRM\Providers\CRMServiceProvider::class,
    App\Modules\HR\Providers\HRServiceProvider::class,
    App\Modules\Finance\Providers\FinanceServiceProvider::class,
];
