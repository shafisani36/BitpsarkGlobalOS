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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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
            'mfa_last_used_timestep' => null,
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

        /** @var User $authUser */
        $authUser = $request->user();

        $result = DB::transaction(function () use ($authUser, $validated): string {
            /** @var User $user */
            $user = User::query()->whereKey($authUser->id)->lockForUpdate()->firstOrFail();

            if (! is_string($user->mfa_secret) || $user->mfa_secret === '') {
                return 'not_enrolled';
            }

            $matchedStep = $this->totp->verifyCode($user->mfa_secret, $validated['code'], $user->mfa_last_used_timestep);
            if ($matchedStep === null) {
                return 'invalid';
            }

            $user->forceFill([
                'mfa_enabled' => true,
                'mfa_last_used_timestep' => $matchedStep,
            ])->save();

            return 'ok';
        });

        if ($result === 'not_enrolled') {
            return ApiResponse::error('MFA_NOT_ENROLLED', 'MFA enrollment has not been initiated.', 400);
        }

        if ($result === 'invalid') {
            return ApiResponse::error('INVALID_MFA_CODE', 'The provided MFA code is invalid or already used.', 422);
        }

        $this->audit->record('auth.mfa_verified', $authUser->id, 'user', (string) $authUser->id, [], $request->ip());

        return ApiResponse::success(['mfa_enabled' => true]);
    }

    public function challenge(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_token' => ['required', 'string'],
            'code' => ['required', 'string'],
        ]);

        $rawUserId = Cache::pull("mfa_challenge:{$validated['challenge_token']}");
        if (! is_int($rawUserId) && ! is_string($rawUserId) || ! is_numeric($rawUserId)) {
            return ApiResponse::error('INVALID_CHALLENGE', 'MFA challenge token is invalid or expired.', 401);
        }
        $userId = (int) $rawUserId;

        $verified = DB::transaction(function () use ($userId, $validated): bool {
            /** @var User $user */
            $user = User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            if (! is_string($user->mfa_secret) || $user->mfa_secret === '') {
                return false;
            }

            $matchedStep = $this->totp->verifyCode($user->mfa_secret, $validated['code'], $user->mfa_last_used_timestep);
            if ($matchedStep === null) {
                return false;
            }

            $user->forceFill(['mfa_last_used_timestep' => $matchedStep])->save();

            return true;
        });

        if (! $verified) {
            return ApiResponse::error('INVALID_MFA_CODE', 'The provided MFA code is invalid or already used.', 422);
        }

        $user = User::query()->findOrFail($userId);
        Auth::guard('web')->login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $this->audit->record('auth.mfa_challenge_succeeded', $user->id, 'user', (string) $user->id, [], $request->ip());

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ]);
    }

    public function verifyRecoveryCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'recovery_code' => ['required', 'string'],
        ]);

        /** @var User $authUser */
        $authUser = $request->user();

        $consumed = DB::transaction(function () use ($authUser, $validated): bool {
            /** @var User $user */
            $user = User::query()->whereKey($authUser->id)->lockForUpdate()->firstOrFail();
            $hashes = $user->mfa_recovery_codes ?? [];

            foreach ($hashes as $index => $hash) {
                if (Hash::check($validated['recovery_code'], $hash)) {
                    unset($hashes[$index]);
                    $user->forceFill(['mfa_recovery_codes' => array_values($hashes)])->save();

                    return true;
                }
            }

            return false;
        });

        if (! $consumed) {
            return ApiResponse::error('INVALID_RECOVERY_CODE', 'The provided recovery code is invalid or already used.', 422);
        }

        $this->audit->record('auth.mfa_recovery_used', $authUser->id, 'user', (string) $authUser->id, [], $request->ip());

        return ApiResponse::success(['verified' => true]);
    }

    public function regenerateRecoveryCodes(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        /** @var User $user */
        $user = $request->user();
        if (! Hash::check($validated['password'], $user->password)) {
            return ApiResponse::error('INVALID_PASSWORD', 'Current password is required to regenerate recovery codes.', 403);
        }

        $recoveryCodes = $this->totp->generateRecoveryCodes();
        $user->forceFill([
            'mfa_recovery_codes' => array_map(static fn (string $c) => Hash::make($c), $recoveryCodes),
        ])->save();

        $this->audit->record('auth.mfa_recovery_regenerated', $user->id, 'user', (string) $user->id, [], $request->ip());

        return ApiResponse::success(['recovery_codes' => $recoveryCodes]);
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
