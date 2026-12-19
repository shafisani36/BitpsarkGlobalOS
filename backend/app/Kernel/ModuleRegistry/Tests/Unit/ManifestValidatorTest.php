<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Tests\Unit;

use App\Kernel\ModuleRegistry\Domain\Services\ManifestValidator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ManifestValidatorTest extends TestCase
{
    public function test_detects_circular_dependencies(): void
    {
        $validator = new ManifestValidator();

        $this->expectException(InvalidArgumentException::class);
        $validator->assertNoCircularDependencies([
            'crm' => ['billing'],
            'billing' => ['crm'],
        ]);
    }
}
