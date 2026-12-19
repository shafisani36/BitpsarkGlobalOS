<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Domain\ValueObjects;

final readonly class StorageObjectReference
{
    public function __construct(
        public string $driver,
        public string $bucket,
        public string $objectKey,
    ) {}
}
