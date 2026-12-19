<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class EncryptionContext
{
    public function __construct(
        public int $tenantId,
        public int $fileId,
        public int $versionNumber,
        public string $kmsKeyId,
    ) {
        if ($tenantId <= 0 || $fileId <= 0 || $versionNumber <= 0) {
            throw new InvalidArgumentException('EncryptionContext identifiers must be positive integers.');
        }
        if (trim($kmsKeyId) === '') {
            throw new InvalidArgumentException('EncryptionContext kmsKeyId must not be empty.');
        }
    }

    public function toAad(): string
    {
        return sprintf(
            'tenant:%d|file:%d|version:%d|kms:%s',
            $this->tenantId,
            $this->fileId,
            $this->versionNumber,
            $this->kmsKeyId,
        );
    }
}
