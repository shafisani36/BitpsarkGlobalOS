<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Domain\Enums;

enum FileStatus: string
{
    case Quarantined = 'quarantined';
    case Active = 'active';
    case Infected = 'infected';
    case DeletionPending = 'deletion_pending';
    case Deleted = 'deleted';
}
