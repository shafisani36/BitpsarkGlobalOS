<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Domain\ValueObjects;

use App\Kernel\FileManagement\Domain\Enums\ScanStatus;

final readonly class ScanResult
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public string $scanner,
        public ScanStatus $status,
        public ?string $engineVersion = null,
        public ?string $threatName = null,
        public array $details = [],
    ) {}

    public function isClean(): bool
    {
        return $this->status === ScanStatus::Clean;
    }
}
