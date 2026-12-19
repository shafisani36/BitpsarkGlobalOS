<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Kernel\Identity\Application\Services\TotpService;
use PHPUnit\Framework\TestCase;

class MfaSecurityTest extends TestCase
{
    public function test_totp_verifies_valid_code_and_rejects_replay(): void
    {
        $totp = new TotpService();
        $secret = $totp->generateSecret();
        $timestamp = 1700000000;
        $step = $totp->currentTimeStep($timestamp);
        $code = $totp->codeForStep($secret, $step);

        $matchedStep = $totp->verifyCode($secret, $code, null, $timestamp);
        $this->assertSame($step, $matchedStep);

        // Replay in the same or earlier timestep must be rejected
        $replay = $totp->verifyCode($secret, $code, $matchedStep, $timestamp);
        $this->assertNull($replay);
    }

    public function test_totp_rejects_invalid_code(): void
    {
        $totp = new TotpService();
        $secret = $totp->generateSecret();

        $this->assertNull($totp->verifyCode($secret, '000000', null, 1700000000));
        $this->assertNull($totp->verifyCode($secret, 'invalid', null, 1700000000));
    }
}
