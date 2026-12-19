<?php

declare(strict_types=1);

use App\Kernel\Authorization\Http\Middleware\EnsurePlatformAdmin;
use App\Kernel\ModuleRegistry\Presentation\Http\Controllers\ModuleRegistryController;
use App\Kernel\ModuleRegistry\Presentation\Http\Controllers\OrganizationModuleController;
use App\Kernel\Tenancy\Http\Middleware\ResolveTenantMiddleware;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/modules')->middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/', [ModuleRegistryController::class, 'index']);
    Route::get('/{name}', [ModuleRegistryController::class, 'show']);

    Route::middleware(EnsurePlatformAdmin::class)->group(function () {
        Route::post('/', [ModuleRegistryController::class, 'store']);
        Route::patch('/{name}/status', [ModuleRegistryController::class, 'toggle']);
    });
});

Route::prefix('api/v1/org/modules')
    ->middleware(['auth:sanctum', ResolveTenantMiddleware::class, 'throttle:60,1'])
    ->group(function () {
        Route::get('/', [OrganizationModuleController::class, 'index']);
        Route::get('/{moduleName}/impact', [OrganizationModuleController::class, 'impact']);
        Route::post('/{moduleName}/install', [OrganizationModuleController::class, 'install']);
        Route::post('/{moduleName}/enable', [OrganizationModuleController::class, 'enable']);
        Route::post('/{moduleName}/disable', [OrganizationModuleController::class, 'disable']);
        Route::post('/{moduleName}/uninstall', [OrganizationModuleController::class, 'uninstall']);
    });
