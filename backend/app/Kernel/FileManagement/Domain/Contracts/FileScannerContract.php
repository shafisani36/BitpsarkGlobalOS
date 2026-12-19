<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Domain\Contracts;

use App\Kernel\FileManagement\Domain\ValueObjects\ScanResult;

interface FileScannerContract
{
    public function scan(string $plaintextBytes, string $declaredMimeType, string $originalName): ScanResult;
}
