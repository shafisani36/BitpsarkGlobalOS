<?php

declare(strict_types=1);

namespace App\Kernel\Identity\Domain\Enums;

enum MembershipStatus: string
{
    case Invited = 'invited';
    case Active = 'active';
    case Suspended = 'suspended';
    case Revoked = 'revoked';

    public function canAccessTenant(): bool
    {
        return $this === self::Active;
    }
}
