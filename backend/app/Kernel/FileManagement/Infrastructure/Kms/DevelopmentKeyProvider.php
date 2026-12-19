<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Kms;

use App\Kernel\FileManagement\Domain\Contracts\KeyManagementContract;
use App\Kernel\FileManagement\Domain\Exceptions\DecryptionFailedException;
use App\Kernel\FileManagement\Domain\Exceptions\FileSecurityException;
use App\Kernel\FileManagement\Domain\ValueObjects\EncryptionContext;
use JsonException;

final class DevelopmentKeyProvider implements KeyManagementContract
{
    public function __construct(
        private readonly string $keyId,
        private readonly string $masterSecret,
        private readonly bool $isProduction,
    ) {}

    public function providerName(): string
    {
        return 'local_development';
    }

    public function defaultKeyId(): string
    {
        return $this->keyId;
    }

    public function wrapKey(string $plaintextDek, EncryptionContext $context): string
    {
        $this->assertAllowedEnvironment();

        if (strlen($plaintextDek) !== 32) {
            throw new FileSecurityException('Data encryption key must be exactly 32 bytes.');
        }

        $kek = $this->deriveKek();
        $iv = random_bytes(12);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintextDek,
            'aes-256-gcm',
            $kek,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $context->toAad(),
            16
        );

        if ($ciphertext === false || strlen($tag) !== 16) {
            throw new FileSecurityException('Failed to wrap DEK using development KMS.');
        }

        try {
            return json_encode([
                'provider' => $this->providerName(),
                'key_id' => $context->kmsKeyId,
                'iv' => base64_encode($iv),
                'tag' => base64_encode($tag),
                'wrapped' => base64_encode($ciphertext),
            ], JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new FileSecurityException('Failed to encode wrapped DEK payload.', 0, $e);
        }
    }

    public function unwrapKey(string $encryptedDek, EncryptionContext $context): string
    {
        $this->assertAllowedEnvironment();

        try {
            /** @var array<string, mixed> $payload */
            $payload = json_decode($encryptedDek, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new DecryptionFailedException('Malformed wrapped DEK payload.', 0, $e);
        }

        $iv = base64_decode((string) ($payload['iv'] ?? ''), true);
        $tag = base64_decode((string) ($payload['tag'] ?? ''), true);
        $wrapped = base64_decode((string) ($payload['wrapped'] ?? ''), true);

        if ($iv === false || $tag === false || $wrapped === false || strlen($iv) !== 12 || strlen($tag) !== 16) {
            throw new DecryptionFailedException('Invalid wrapped DEK envelope parameters.');
        }

        $plaintextDek = openssl_decrypt(
            $wrapped,
            'aes-256-gcm',
            $this->deriveKek(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $context->toAad()
        );

        if ($plaintextDek === false || strlen($plaintextDek) !== 32) {
            throw new DecryptionFailedException('KMS DEK unwrapping failed authentication.');
        }

        return $plaintextDek;
    }

    private function assertAllowedEnvironment(): void
    {
        if ($this->isProduction) {
            throw new FileSecurityException('DevelopmentKeyProvider is strictly forbidden in production.');
        }
    }

    private function deriveKek(): string
    {
        $secret = $this->masterSecret;
        if ($secret === '') {
            throw new FileSecurityException('Local KMS master key is not configured.');
        }

        return hash_hkdf('sha256', $secret, 32, 'bitspark-file-kek-v1');
    }
}
