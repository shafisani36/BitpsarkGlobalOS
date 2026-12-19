<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Domain\Services;

use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleName;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleVersion;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

final class ManifestValidator
{
    /**
     * @param  array<string, mixed>  $manifest
     */
    public function validate(array $manifest): void
    {
        if (! isset($manifest['name']) || ! is_string($manifest['name'])) {
            throw new InvalidArgumentException('Module manifest must contain a valid string "name".');
        }
        new ModuleName($manifest['name']);

        if (! isset($manifest['version']) || ! is_string($manifest['version'])) {
            throw new InvalidArgumentException('Module manifest must contain a valid string "version".');
        }
        new ModuleVersion($manifest['version']);

        if (isset($manifest['provider'])) {
            if (! is_string($manifest['provider']) || ! str_starts_with($manifest['provider'], 'App\\Modules\\')) {
                throw new InvalidArgumentException('Module provider must belong to the App\\Modules\\ namespace.');
            }
            if (! class_exists($manifest['provider']) || ! is_subclass_of($manifest['provider'], ServiceProvider::class)) {
                throw new InvalidArgumentException('Module manifest provider class must extend Illuminate\\Support\\ServiceProvider.');
            }
        }

        if (isset($manifest['capabilities'])) {
            if (! is_array($manifest['capabilities'])) {
                throw new InvalidArgumentException('Module capabilities must be an array.');
            }
            foreach ($manifest['capabilities'] as $capability) {
                if (! is_string($capability) || ! preg_match('/^[a-z0-9_]+\.[a-z0-9_]+\.[a-z0-9_]+$/', $capability)) {
                    throw new InvalidArgumentException('Invalid capability format: '.(is_string($capability) ? $capability : 'non-string'));
                }
            }
        }
    }

    /**
     * Detect circular dependencies across a map of module => dependencies[].
     *
     * @param  array<string, string[]>  $graph
     */
    public function assertNoCircularDependencies(array $graph): void
    {
        $visiting = [];
        $visited = [];

        $dfs = function (string $node) use (&$dfs, &$visiting, &$visited, $graph): void {
            if (isset($visiting[$node])) {
                throw new InvalidArgumentException("Circular module dependency detected involving [{$node}].");
            }
            if (isset($visited[$node])) {
                return;
            }

            $visiting[$node] = true;
            foreach ($graph[$node] ?? [] as $dep) {
                $dfs($dep);
            }
            unset($visiting[$node]);
            $visited[$node] = true;
        };

        foreach (array_keys($graph) as $module) {
            $dfs($module);
        }
    }
}
