<?php

declare(strict_types=1);

use App\Kernel\Authorization\Providers\AuthorizationServiceProvider;
use App\Kernel\Communication\Providers\CommunicationServiceProvider;
use App\Kernel\FileManagement\Infrastructure\Providers\FileManagementServiceProvider;
use App\Kernel\Identity\Providers\IdentityServiceProvider;
use App\Kernel\ModuleRegistry\Providers\ModuleRegistryServiceProvider;
use App\Kernel\Subscription\Providers\SubscriptionServiceProvider;
use App\Kernel\Workflow\Providers\WorkflowServiceProvider;
use App\Modules\CRM\Providers\CRMServiceProvider;
use App\Modules\Finance\Providers\FinanceServiceProvider;
use App\Modules\HR\Providers\HRServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    IdentityServiceProvider::class,
    AuthorizationServiceProvider::class,
    SubscriptionServiceProvider::class,
    WorkflowServiceProvider::class,
    ModuleRegistryServiceProvider::class,
    CommunicationServiceProvider::class,
    FileManagementServiceProvider::class,
    CRMServiceProvider::class,
    HRServiceProvider::class,
    FinanceServiceProvider::class,
];
