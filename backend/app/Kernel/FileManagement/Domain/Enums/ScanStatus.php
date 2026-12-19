<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Domain\Enums;

enum ScanStatus: string
{
    case Pending = 'pending';
    case Clean = 'clean';
    case Infected = 'infected';
    case Failed = 'failed';
}
