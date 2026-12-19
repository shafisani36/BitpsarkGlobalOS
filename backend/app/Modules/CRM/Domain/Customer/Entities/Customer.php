<?php

declare(strict_types=1);

namespace App\Modules\CRM\Domain\Customer\Entities;

use App\Modules\CRM\Domain\Customer\ValueObjects\CustomerStatus;
use App\Modules\CRM\Domain\Customer\ValueObjects\EmailAddress;

final class Customer
{
    public function __construct(
        public readonly ?int $id,
        public string $name,
        public readonly EmailAddress $email,
        public ?string $company = null,
        private CustomerStatus $status = CustomerStatus::Active,
    ) {}

    public function status(): CustomerStatus
    {
        return $this->status;
    }

    public function markInactive(): void
    {
        $this->status = CustomerStatus::Inactive;
    }

    public function activate(): void
    {
        $this->status = CustomerStatus::Active;
    }
}
