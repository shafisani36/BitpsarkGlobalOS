<?php

declare(strict_types=1);

namespace App\Kernel\Authorization\Domain\Enums;

enum DataScope: string
{
    case Own = 'own';
    case Assigned = 'assigned';
    case Team = 'team';
    case Department = 'department';
    case Organization = 'organization';

    public function rank(): int
    {
        return match ($this) {
            self::Own => 1,
            self::Assigned => 2,
            self::Team => 3,
            self::Department => 4,
            self::Organization => 5,
        };
    }
}
