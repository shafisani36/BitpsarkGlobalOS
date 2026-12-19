<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Domain\Contracts;

use App\Kernel\FileManagement\Domain\ValueObjects\EncryptionContext;

interface KeyManagementContract
{
    public function providerName(): string;

    public function defaultKeyId(): string;

    /**
     * Wrap a 32-byte plaintext DEK using KMS and bind to EncryptionContext AAD.
     */
    public function wrapKey(string $plaintextDek, EncryptionContext $context): string;

    /**
     * Unwrap an encrypted DEK using KMS and verify EncryptionContext AAD.
     */
    public function unwrapKey(string $encryptedDek, EncryptionContext $context): string;
}
