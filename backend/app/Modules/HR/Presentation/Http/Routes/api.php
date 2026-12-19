<?php

declare(strict_types=1);

use App\Kernel\ModuleRegistry\Presentation\Http\Middleware\EnsureModuleEnabled;
use App\Kernel\Tenancy\Http\Middleware\ResolveTenantMiddleware;
use App\Modules\HR\Presentation\Http\Controllers\EmployeeController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/hr')
    ->middleware(['auth:sanctum', ResolveTenantMiddleware::class, EnsureModuleEnabled::class.':hr', 'throttle:60,1'])
    ->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index']);
    });
