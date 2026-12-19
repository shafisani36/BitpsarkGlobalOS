<?php

declare(strict_types=1);

namespace App\Modules\CRM\Domain\Opportunity;

final class Opportunity
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $customerId,
        public string $title,
        public float $amount,
        public string $stage = 'prospecting',
    ) {}

    public function advanceTo(string $stage): void
    {
        $this->stage = $stage;
    }
}
