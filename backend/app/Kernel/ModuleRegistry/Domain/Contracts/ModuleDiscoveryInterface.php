<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Domain\Contracts;

interface ModuleDiscoveryInterface
{
    /**
     * Discover module manifests from the filesystem.
     *
     * @return array<int, array{name: string, version: string, provider?: string, dependencies?: string[], description?: string}>
     */
    public function discover(): array;
}
