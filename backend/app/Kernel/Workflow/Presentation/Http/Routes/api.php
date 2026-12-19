<?php

declare(strict_types=1);

use App\Kernel\Tenancy\Http\Middleware\ResolveTenantMiddleware;
use App\Kernel\Workflow\Presentation\Http\Controllers\WorkflowController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/workflows')
    ->middleware(['auth:sanctum', ResolveTenantMiddleware::class, 'throttle:60,1'])
    ->group(function () {
        Route::get('/', [WorkflowController::class, 'index']);
        Route::get('/{workflowId}', [WorkflowController::class, 'show']);
        Route::post('/approvals/{approvalId}/decide', [WorkflowController::class, 'decideApproval']);
        Route::post('/{workflowId}/cancel', [WorkflowController::class, 'cancel']);
    });
