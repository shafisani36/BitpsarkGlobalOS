<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Infrastructure\Discovery;

use App\Kernel\ModuleRegistry\Domain\Contracts\ModuleDiscoveryInterface;

final class FilesystemModuleDiscovery implements ModuleDiscoveryInterface
{
    public function __construct(
        private readonly string $modulesPath,
    ) {}

    public function discover(): array
    {
        if (! is_dir($this->modulesPath)) {
            return [];
        }

        $manifests = [];
        $entries = scandir($this->modulesPath);

        if ($entries === false) {
            return [];
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $manifestFile = $this->modulesPath.DIRECTORY_SEPARATOR.$entry.DIRECTORY_SEPARATOR.'Manifest'.DIRECTORY_SEPARATOR.'module.json';
            if (! is_file($manifestFile)) {
                continue;
            }

            $raw = file_get_contents($manifestFile);
            if ($raw === false) {
                continue;
            }

            $decoded = json_decode($raw, true);
            if (is_array($decoded) && isset($decoded['name'], $decoded['version'])) {
                $manifests[] = $decoded;
            }
        }

        return $manifests;
    }
}
