<?php

declare(strict_types=1);

use App\Kernel\Identity\Presentation\Http\Controllers\AuthController;
use App\Kernel\Identity\Presentation\Http\Controllers\MfaController;
use App\Kernel\Identity\Presentation\Http\Controllers\OrganizationController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/auth/mfa/challenge', [MfaController::class, 'challenge'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/sessions/revoke', [AuthController::class, 'revokeAllSessions']);

        Route::post('/auth/mfa/enroll', [MfaController::class, 'enroll']);
        Route::post('/auth/mfa/verify', [MfaController::class, 'verify']);
        Route::post('/auth/mfa/recovery', [MfaController::class, 'verifyRecoveryCode']);
        Route::post('/auth/mfa/recovery/regenerate', [MfaController::class, 'regenerateRecoveryCodes']);
        Route::post('/auth/mfa/disable', [MfaController::class, 'disable']);

        Route::get('/organizations', [OrganizationController::class, 'index']);
        Route::post('/organizations', [OrganizationController::class, 'store']);
        Route::post('/organizations/switch', [OrganizationController::class, 'switchOrganization']);
        Route::post('/organizations/invitations/accept', [OrganizationController::class, 'acceptInvitation']);
        Route::patch('/organizations/{organizationId}/status', [OrganizationController::class, 'updateStatus']);
        Route::post('/organizations/{organizationId}/invitations', [OrganizationController::class, 'invite']);
    });
});
