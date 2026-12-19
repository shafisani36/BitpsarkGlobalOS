<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Domain\ValueObjects;

enum ModuleStatus: string
{
    case Enabled = 'enabled';
    case Disabled = 'disabled';
}
