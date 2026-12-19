<?php

declare(strict_types=1);

use App\Kernel\Authorization\Http\Middleware\EnsurePlatformAdmin;
use App\Kernel\ModuleRegistry\Presentation\Http\Controllers\ModuleRegistryController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/modules')->middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/', [ModuleRegistryController::class, 'index']);
    Route::get('/{name}', [ModuleRegistryController::class, 'show']);

    Route::middleware(EnsurePlatformAdmin::class)->group(function () {
        Route::post('/', [ModuleRegistryController::class, 'store']);
        Route::patch('/{name}/status', [ModuleRegistryController::class, 'toggle']);
    });
});
