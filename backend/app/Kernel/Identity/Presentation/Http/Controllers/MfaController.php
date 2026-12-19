<?php

declare(strict_types=1);

namespace App\Kernel\Identity\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Kernel\Audit\AuditLogger;
use App\Kernel\Identity\Application\Services\TotpService;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MfaController extends Controller
{
    public function __construct(
        private readonly TotpService $totp,
        private readonly AuditLogger $audit,
    ) {}

    public function enroll(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $secret = $this->totp->generateSecret();
        $recoveryCodes = $this->totp->generateRecoveryCodes();

        $user->forceFill([
            'mfa_secret' => $secret,
            'mfa_recovery_codes' => array_map(static fn (string $c) => Hash::make($c), $recoveryCodes),
            'mfa_enabled' => false,
        ])->save();

        $this->audit->record('auth.mfa_enrollment_initiated', $user->id, 'user', (string) $user->id, [], $request->ip());

        return ApiResponse::success([
            'secret' => $secret,
            'recovery_codes' => $recoveryCodes,
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string'],
        ]);

        /** @var User $user */
        $user = $request->user();
        if (! is_string($user->mfa_secret) || $user->mfa_secret === '') {
            return ApiResponse::error('MFA_NOT_ENROLLED', 'MFA enrollment has not been initiated.', 400);
        }

        $matchedStep = $this->totp->verifyCode($user->mfa_secret, $validated['code'], $user->mfa_last_used_timestep);
        if ($matchedStep === null) {
            return ApiResponse::error('INVALID_MFA_CODE', 'The provided MFA code is invalid or already used.', 422);
        }

        $user->forceFill([
            'mfa_enabled' => true,
            'mfa_last_used_timestep' => $matchedStep,
        ])->save();

        $this->audit->record('auth.mfa_verified', $user->id, 'user', (string) $user->id, [], $request->ip());

        return ApiResponse::success(['mfa_enabled' => true]);
    }

    public function disable(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        /** @var User $user */
        $user = $request->user();
        if (! Hash::check($validated['password'], $user->password)) {
            return ApiResponse::error('INVALID_PASSWORD', 'Current password is required to disable MFA.', 403);
        }

        $user->forceFill([
            'mfa_enabled' => false,
            'mfa_secret' => null,
            'mfa_recovery_codes' => null,
            'mfa_last_used_timestep' => null,
        ])->save();

        $this->audit->record('auth.mfa_disabled', $user->id, 'user', (string) $user->id, [], $request->ip());

        return ApiResponse::success(['mfa_enabled' => false]);
    }
}
