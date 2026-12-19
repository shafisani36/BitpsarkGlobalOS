<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Domain\ValueObjects;

enum ModuleHealthStatus: string
{
    case Healthy = 'healthy';
    case Degraded = 'degraded';
    case Unhealthy = 'unhealthy';
    case Unknown = 'unknown';
}
