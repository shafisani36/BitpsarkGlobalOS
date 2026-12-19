<?php

declare(strict_types=1);

namespace App\Kernel\Identity\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Kernel\Audit\AuditLogger;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user !== null && $user->isLocked()) {
            $this->audit->record('auth.login_locked', $user->id, 'user', (string) $user->id, [], $request->ip());

            return ApiResponse::error('ACCOUNT_LOCKED', 'Account is temporarily locked due to failed login attempts.', 423);
        }

        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            if ($user !== null) {
                $attempts = $user->failed_login_attempts + 1;
                $user->forceFill([
                    'failed_login_attempts' => $attempts,
                    'locked_until' => $attempts >= 5 ? now()->addMinutes(15) : null,
                ])->save();
            }

            $this->audit->record('auth.login_failed', $user?->id, 'user', $user ? (string) $user->id : null, [
                'email' => $credentials['email'],
            ], $request->ip());

            return ApiResponse::error('INVALID_CREDENTIALS', 'The provided credentials are incorrect.', 401);
        }

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        // Enforce MFA before establishing an authenticated session
        if ((bool) $user->mfa_enabled) {
            $challengeToken = Str::random(64);
            Cache::put("mfa_challenge:{$challengeToken}", $user->id, 300);

            $this->audit->record('auth.mfa_challenge_issued', $user->id, 'user', (string) $user->id, [], $request->ip());

            return ApiResponse::success([
                'mfa_required' => true,
                'challenge_token' => $challengeToken,
            ], 202);
        }

        Auth::guard('web')->login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $this->audit->record('auth.login_succeeded', $user->id, 'user', (string) $user->id, [], $request->ip());

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'mfa_required' => false,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return ApiResponse::success([
            'id' => $user?->id,
            'name' => $user?->name,
            'email' => $user?->email,
            'is_platform_admin' => $user !== null && (bool) $user->is_platform_admin,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $this->audit->record('auth.logout', $userId, 'user', $userId ? (string) $userId : null, [], $request->ip());

        return ApiResponse::success(['logged_out' => true]);
    }

    public function revokeAllSessions(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            return ApiResponse::error('UNAUTHENTICATED', 'Authentication is required.', 401);
        }

        DB::table('sessions')->where('user_id', $user->id)->delete();
        $this->audit->record('auth.sessions_revoked', $user->id, 'user', (string) $user->id, [], $request->ip());

        return ApiResponse::success(['revoked' => true]);
    }
}
