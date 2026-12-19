<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Kernel\Identity\Application\Services\TotpService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MfaSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_totp_verifies_valid_code_and_rejects_replay_and_expired(): void
    {
        $totp = new TotpService;
        $secret = $totp->generateSecret();
        $timestamp = 1700000000;
        $step = $totp->currentTimeStep($timestamp);
        $code = $totp->codeForStep($secret, $step);

        $matchedStep = $totp->verifyCode($secret, $code, null, $timestamp);
        $this->assertSame($step, $matchedStep);

        // Simultaneous reuse in the same timestep must be rejected
        $this->assertNull($totp->verifyCode($secret, $code, $matchedStep, $timestamp));

        // Expired code (2 minutes older) must be rejected
        $expiredCode = $totp->codeForStep($secret, $step - 4);
        $this->assertNull($totp->verifyCode($secret, $expiredCode, null, $timestamp));
    }

    public function test_mfa_enrollment_recovery_code_one_time_use_and_disable_requires_password(): void
    {
        $user = User::create([
            'name' => 'MFA User',
            'email' => 'mfa@example.com',
            'password' => Hash::make('correct-password-123'),
        ]);

        $enroll = $this->actingAs($user)->postJson('/api/v1/auth/mfa/enroll');
        $enroll->assertStatus(200);
        $recoveryCodes = $enroll->json('data.recovery_codes');
        $this->assertCount(8, $recoveryCodes);

        // Enrollment alone must not enable MFA before verification
        $this->assertFalse((bool) $user->fresh()?->mfa_enabled);

        // Recovery code works once, then is rejected on reuse
        $this->actingAs($user)->postJson('/api/v1/auth/mfa/recovery', [
            'recovery_code' => $recoveryCodes[0],
        ])->assertStatus(200);

        $this->actingAs($user)->postJson('/api/v1/auth/mfa/recovery', [
            'recovery_code' => $recoveryCodes[0],
        ])->assertStatus(422);

        // Disablement without valid password must fail with 403
        $this->actingAs($user)->postJson('/api/v1/auth/mfa/disable', [
            'password' => 'wrong-password',
        ])->assertStatus(403);
    }

    public function test_login_with_mfa_enabled_issues_challenge_without_granting_session(): void
    {
        $totp = new TotpService;
        $secret = $totp->generateSecret();

        $user = User::create([
            'name' => 'MFA Login User',
            'email' => 'mfalogin@example.com',
            'password' => Hash::make('correct-password-123'),
            'is_platform_admin' => false,
            'mfa_enabled' => true,
        ]);
        $user->forceFill(['mfa_secret' => $secret])->save();

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'mfalogin@example.com',
            'password' => 'correct-password-123',
        ]);

        $login->assertStatus(202)
            ->assertJsonPath('data.mfa_required', true);

        $challengeToken = $login->json('data.challenge_token');
        $this->assertIsString($challengeToken);

        // User must NOT be authenticated before completing MFA challenge
        $this->getJson('/api/v1/auth/me')->assertStatus(401);

        $code = $totp->codeForStep($secret, $totp->currentTimeStep());
        $this->postJson('/api/v1/auth/mfa/challenge', [
            'challenge_token' => $challengeToken,
            'code' => $code,
        ])->assertStatus(200);

        $this->getJson('/api/v1/auth/me')->assertStatus(200);
    }
}
