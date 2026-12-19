<?php

declare(strict_types=1);

namespace App\Kernel\Identity\Application\Services;

use Illuminate\Support\Str;

/**
 * RFC 6238 TOTP implementation (SHA-1, 30s step, 6 digits).
 */
final class TotpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $length = 32): string
    {
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, 31)];
        }

        return $secret;
    }

    /**
     * @return string[]
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(5).'-'.Str::random(5));
        }

        return $codes;
    }

    public function currentTimeStep(?int $timestamp = null): int
    {
        return (int) floor(($timestamp ?? time()) / 30);
    }

    /**
     * Verify a 6-digit TOTP code with +-1 step drift tolerance and replay protection.
     *
     * @return int|null The matched timestep on success (for replay tracking), or null on failure.
     */
    public function verifyCode(string $secret, string $code, ?int $lastUsedStep = null, ?int $timestamp = null): ?int
    {
        if (! preg_match('/^\d{6}$/', $code)) {
            return null;
        }

        $currentStep = $this->currentTimeStep($timestamp);

        foreach ([-1, 0, 1] as $offset) {
            $step = $currentStep + $offset;
            if ($lastUsedStep !== null && $step <= $lastUsedStep) {
                continue;
            }

            if (hash_equals($this->codeForStep($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    public function codeForStep(string $secret, int $step): string
    {
        $binarySecret = $this->base32Decode($secret);
        $timeBytes = pack('N*', 0).pack('N*', $step);
        $hash = hash_hmac('sha1', $timeBytes, $binarySecret, true);
        $offset = ord($hash[19]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );

        return str_pad((string) ($truncated % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $input): string
    {
        $cleaned = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $input) ?? '');
        $bits = '';
        $output = '';

        for ($i = 0, $len = strlen($cleaned); $i < $len; $i++) {
            $val = strpos(self::BASE32_ALPHABET, $cleaned[$i]);
            if ($val === false) {
                continue;
            }
            $bits .= str_pad(decbin($val), 5, '0', STR_PAD_LEFT);
        }

        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $output .= chr((int) bindec($byte));
            }
        }

        return $output;
    }
}
