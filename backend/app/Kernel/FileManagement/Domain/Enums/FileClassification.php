<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Domain\Enums;

enum FileClassification: string
{
    case PublicInternal = 'public_internal';
    case Internal = 'internal';
    case Confidential = 'confidential';
    case Restricted = 'restricted';

    public function allowsExternalShare(): bool
    {
        return match ($this) {
            self::PublicInternal, self::Internal => true,
            self::Confidential, self::Restricted => false,
        };
    }

    public function allowsAiRead(): bool
    {
        return $this !== self::Restricted;
    }
}
