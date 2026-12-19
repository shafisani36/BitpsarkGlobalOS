<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class BoundaryRulesTest extends TestCase
{
    private string $appPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->appPath = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'app';
    }

    public function test_shared_does_not_depend_on_modules_or_kernel(): void
    {
        foreach ($this->phpFiles($this->appPath.DIRECTORY_SEPARATOR.'Shared') as $file) {
            $contents = (string) file_get_contents($file);
            $this->assertStringNotContainsString('App\\Modules\\', $contents, "Shared file {$file} must not depend on App\\Modules");
            $this->assertStringNotContainsString('App\\Kernel\\', $contents, "Shared file {$file} must not depend on App\\Kernel");
        }
    }

    public function test_kernel_does_not_depend_on_business_modules(): void
    {
        foreach ($this->phpFiles($this->appPath.DIRECTORY_SEPARATOR.'Kernel') as $file) {
            $contents = (string) file_get_contents($file);
            $this->assertStringNotContainsString('App\\Modules\\', $contents, "Kernel file {$file} must not depend on App\\Modules");
        }
    }

    public function test_domain_layers_do_not_depend_on_http_or_infrastructure(): void
    {
        foreach ($this->phpFiles($this->appPath) as $file) {
            $normalized = str_replace('\\', '/', $file);
            if (! str_contains($normalized, '/Domain/')) {
                continue;
            }

            $contents = (string) file_get_contents($file);
            $this->assertStringNotContainsString('Illuminate\\Http\\', $contents, "Domain file {$file} must not depend on Illuminate\\Http");
            $this->assertStringNotContainsString('\\Infrastructure\\', $contents, "Domain file {$file} must not depend on Infrastructure");
        }
    }

    /**
     * @return string[]
     */
    private function phpFiles(string $directory): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }
}
