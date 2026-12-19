<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Domain\Entities;

use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleName;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleStatus;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleVersion;

final class Module
{
    /**
     * @param  string[]  $dependencies
     */
    public function __construct(
        public readonly ?int $id,
        public readonly ModuleName $name,
        public readonly ModuleVersion $version,
        private ModuleStatus $status,
        public readonly ?string $providerClass = null,
        public readonly array $dependencies = [],
        public readonly ?string $description = null,
    ) {}

    public function status(): ModuleStatus
    {
        return $this->status;
    }

    public function isEnabled(): bool
    {
        return $this->status === ModuleStatus::Enabled;
    }

    public function enable(): void
    {
        $this->status = ModuleStatus::Enabled;
    }

    public function disable(): void
    {
        $this->status = ModuleStatus::Disabled;
    }
}
