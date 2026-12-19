<?php

declare(strict_types=1);

namespace App\Modules\CRM\Interfaces\Contracts;

final readonly class CustomerSummaryDTO
{
    public function __construct(
        public int $id,
        public int $organizationId,
        public string $name,
        public string $email,
        public ?string $company,
    ) {}
}
