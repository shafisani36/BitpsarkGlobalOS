<?php

declare(strict_types=1);

namespace App\Modules\CRM\Tests\Architecture;

use PHPUnit\Framework\TestCase;

class CrmModuleStructureTest extends TestCase
{
    public function test_manifest_files_exist(): void
    {
        $manifestDir = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'Manifest';

        $this->assertFileExists($manifestDir.DIRECTORY_SEPARATOR.'module.json');
        $this->assertFileExists($manifestDir.DIRECTORY_SEPARATOR.'capabilities.json');
        $this->assertFileExists($manifestDir.DIRECTORY_SEPARATOR.'dependencies.json');
    }
}
