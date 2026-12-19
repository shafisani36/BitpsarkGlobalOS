<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Kernel\FileManagement\Presentation\Http\Controllers\FileController;
use App\Kernel\Tenancy\Http\Middleware\ResolveTenantMiddleware;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);
    Route::get('/health/live', [HealthController::class, 'live']);
    Route::get('/health/ready', [HealthController::class, 'ready']);
    Route::get('/file-shares/{token}', [FileController::class, 'downloadShare'])->middleware('throttle:30,1');

    Route::middleware(['auth:sanctum', ResolveTenantMiddleware::class, 'throttle:60,1'])->group(function () {
        Route::apiResource('projects', ProjectController::class);

        Route::prefix('files')->group(function () {
            Route::get('/', [FileController::class, 'index']);
            Route::post('/upload', [FileController::class, 'upload']);
            Route::get('/{fileId}', [FileController::class, 'show'])->whereNumber('fileId');
            Route::get('/{fileId}/download', [FileController::class, 'download'])->whereNumber('fileId');
            Route::post('/{fileId}/associations', [FileController::class, 'associate'])->whereNumber('fileId');
            Route::post('/{fileId}/shares', [FileController::class, 'share'])->whereNumber('fileId');
            Route::delete('/{fileId}/shares/{shareId}', [FileController::class, 'revokeShare'])->whereNumber(['fileId', 'shareId']);
            Route::delete('/{fileId}', [FileController::class, 'destroy'])->whereNumber('fileId');
        });
    });
});
