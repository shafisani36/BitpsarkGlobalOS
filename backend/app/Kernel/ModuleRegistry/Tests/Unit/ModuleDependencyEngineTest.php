<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Tests\Unit;

use App\Kernel\ModuleRegistry\Domain\Services\SemverMatcher;
use PHPUnit\Framework\TestCase;

class ModuleDependencyEngineTest extends TestCase
{
    public function test_semver_matcher_evaluates_caret_and_range_constraints(): void
    {
        $this->assertTrue(SemverMatcher::satisfies('1.2.5', '^1.0.0'));
        $this->assertFalse(SemverMatcher::satisfies('2.0.0', '^1.0.0'));
        $this->assertTrue(SemverMatcher::satisfies('2.1.0', '>=2.0.0 <3.0.0'));
        $this->assertFalse(SemverMatcher::satisfies('3.0.0', '>=2.0.0 <3.0.0'));
    }
}
