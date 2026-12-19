<?php

declare(strict_types=1);

use App\Kernel\ModuleRegistry\Presentation\Http\Middleware\EnsureModuleEnabled;
use App\Kernel\Tenancy\Http\Middleware\ResolveTenantMiddleware;
use App\Modules\Finance\Presentation\Http\Controllers\InvoiceController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/finance')
    ->middleware(['auth:sanctum', ResolveTenantMiddleware::class, EnsureModuleEnabled::class.':finance', 'throttle:60,1'])
    ->group(function () {
        Route::get('/invoices', [InvoiceController::class, 'index']);
    });
