<?php

declare(strict_types=1);

namespace App\Modules\CRM\Domain\Customer\ValueObjects;

enum CustomerStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Churned = 'churned';
}
