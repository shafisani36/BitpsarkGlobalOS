<?php

declare(strict_types=1);

use App\Kernel\Authorization\Http\Middleware\EnsurePlatformAdmin;
use App\Kernel\Subscription\Presentation\Http\Controllers\BillingWebhookController;
use App\Kernel\Subscription\Presentation\Http\Controllers\OrganizationBillingController;
use App\Kernel\Subscription\Presentation\Http\Controllers\PlatformBillingController;
use App\Kernel\Tenancy\Http\Middleware\ResolveTenantMiddleware;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->group(function () {
    Route::post('/webhooks/billing', [BillingWebhookController::class, 'handle'])->middleware('throttle:120,1');

    Route::middleware(['auth:sanctum', EnsurePlatformAdmin::class, 'throttle:60,1'])
        ->prefix('platform')
        ->group(function () {
            Route::post('/plans', [PlatformBillingController::class, 'createPlan']);
            Route::post('/organizations/{organizationId}/entitlements/override', [PlatformBillingController::class, 'setOverride']);
            Route::get('/billing-events', [PlatformBillingController::class, 'listBillingEvents']);
        });

    Route::middleware(['auth:sanctum', ResolveTenantMiddleware::class, 'throttle:60,1'])
        ->prefix('billing')
        ->group(function () {
            Route::get('/plans', [OrganizationBillingController::class, 'plans']);
            Route::get('/subscription', [OrganizationBillingController::class, 'current']);
            Route::get('/usage', [OrganizationBillingController::class, 'usage']);
            Route::post('/subscription/cancel', [OrganizationBillingController::class, 'cancel']);
        });
});
