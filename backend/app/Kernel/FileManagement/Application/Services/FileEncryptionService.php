<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Application\Services;

use App\Kernel\FileManagement\Domain\Contracts\KeyManagementContract;
use App\Kernel\FileManagement\Domain\Exceptions\DecryptionFailedException;
use App\Kernel\FileManagement\Domain\Exceptions\FileSecurityException;
use App\Kernel\FileManagement\Domain\ValueObjects\EncryptionContext;

final class FileEncryptionService
{
    public function __construct(
        private readonly KeyManagementContract $kms,
    ) {}

    /**
     * @return array{
     *   ciphertext: string,
     *   encrypted_dek: string,
     *   iv: string,
     *   tag: string,
     *   checksum_sha256: string,
     *   kms_key_id: string,
     *   algorithm: string
     * }
     */
    public function encrypt(string $plaintext, EncryptionContext $context): array
    {
        $dek = random_bytes(32);
        $iv = random_bytes(12);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            $dek,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $context->toAad(),
            16
        );

        if ($ciphertext === false || strlen($tag) !== 16) {
            throw new FileSecurityException('AES-256-GCM encryption failed.');
        }

        $encryptedDek = $this->kms->wrapKey($dek, $context);
        $checksum = hash('sha256', $plaintext);

        return [
            'ciphertext' => $ciphertext,
            'encrypted_dek' => $encryptedDek,
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
            'checksum_sha256' => $checksum,
            'kms_key_id' => $context->kmsKeyId,
            'algorithm' => 'AES-256-GCM',
        ];
    }

    public function decrypt(
        string $ciphertext,
        string $encryptedDek,
        string $ivBase64,
        string $tagBase64,
        EncryptionContext $context,
    ): string {
        $iv = base64_decode($ivBase64, true);
        $tag = base64_decode($tagBase64, true);

        if ($iv === false || $tag === false || strlen($iv) !== 12 || strlen($tag) !== 16) {
            throw new DecryptionFailedException('Invalid encryption IV or authentication tag.');
        }

        $dek = $this->kms->unwrapKey($encryptedDek, $context);

        $plaintext = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $dek,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $context->toAad()
        );

        if ($plaintext === false) {
            throw new DecryptionFailedException('Ciphertext authentication failed (tampered data or wrong context).');
        }

        return $plaintext;
    }
}
