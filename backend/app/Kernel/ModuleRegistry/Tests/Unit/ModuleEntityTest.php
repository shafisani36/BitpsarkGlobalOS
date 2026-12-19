<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Tests\Unit;

use App\Kernel\ModuleRegistry\Domain\Entities\Module;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleName;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleStatus;
use App\Kernel\ModuleRegistry\Domain\ValueObjects\ModuleVersion;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ModuleEntityTest extends TestCase
{
    public function test_module_can_be_enabled_and_disabled(): void
    {
        $module = new Module(
            id: 1,
            name: new ModuleName('Billing'),
            version: new ModuleVersion('1.2.0'),
            status: ModuleStatus::Disabled,
        );

        $this->assertSame('billing', $module->name->value);
        $this->assertFalse($module->isEnabled());

        $module->enable();
        $this->assertTrue($module->isEnabled());

        $module->disable();
        $this->assertFalse($module->isEnabled());
    }

    public function test_invalid_module_name_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ModuleName('123-invalid');
    }

    public function test_invalid_module_version_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ModuleVersion('v1');
    }
}
