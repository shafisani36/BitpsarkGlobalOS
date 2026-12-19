<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Kernel\ModuleRegistry\Domain\Services\ManifestValidator;
use App\Providers\AppServiceProvider;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ModuleSecurityTest extends TestCase
{
    public function test_rejects_provider_outside_trusted_modules_namespace(): void
    {
        $validator = new ManifestValidator;

        $this->expectException(InvalidArgumentException::class);
        $validator->validate([
            'name' => 'malicious',
            'version' => '1.0.0',
            'provider' => AppServiceProvider::class,
        ]);
    }
}
