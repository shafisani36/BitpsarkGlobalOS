<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Domain\Enums;

enum FileAction: string
{
    case Upload = 'upload';
    case ViewMetadata = 'view_metadata';
    case Download = 'download';
    case Share = 'share';
    case Associate = 'associate';
    case Delete = 'delete';
    case Purge = 'purge';
    case AiRead = 'ai_read';
}
