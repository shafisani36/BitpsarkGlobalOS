<?php

declare(strict_types=1);

use App\Kernel\Authorization\Presentation\Http\Controllers\RbacController;
use App\Kernel\Tenancy\Http\Middleware\ResolveTenantMiddleware;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/rbac')
    ->middleware(['auth:sanctum', ResolveTenantMiddleware::class, 'throttle:60,1'])
    ->group(function () {
        Route::get('/roles', [RbacController::class, 'listRoles']);
        Route::post('/roles', [RbacController::class, 'createRole']);
        Route::post('/assign', [RbacController::class, 'assignRole']);
    });
