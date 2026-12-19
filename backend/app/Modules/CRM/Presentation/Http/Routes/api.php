<?php

declare(strict_types=1);

use App\Kernel\ModuleRegistry\Presentation\Http\Middleware\EnsureModuleEnabled;
use App\Kernel\Tenancy\Http\Middleware\ResolveTenantMiddleware;
use App\Modules\CRM\Presentation\Http\Controllers\CustomerController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/crm')
    ->middleware(['auth:sanctum', ResolveTenantMiddleware::class, EnsureModuleEnabled::class.':crm', 'throttle:60,1'])
    ->group(function () {
        Route::get('/customers', [CustomerController::class, 'index']);
        Route::post('/customers', [CustomerController::class, 'store']);
        Route::get('/customers/{id}', [CustomerController::class, 'show']);
    });
