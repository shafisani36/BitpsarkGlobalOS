<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Kernel\Tenancy\Http\Middleware\ResolveTenantMiddleware;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);
    Route::get('/health/live', [HealthController::class, 'live']);
    Route::get('/health/ready', [HealthController::class, 'ready']);

    Route::middleware(['auth:sanctum', ResolveTenantMiddleware::class, 'throttle:60,1'])->group(function () {
        Route::apiResource('projects', ProjectController::class);
    });
});
