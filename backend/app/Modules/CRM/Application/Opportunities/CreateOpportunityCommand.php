<?php

declare(strict_types=1);

namespace App\Modules\CRM\Application\Opportunities;

use App\Modules\CRM\Domain\Opportunity\Opportunity;

final readonly class CreateOpportunityCommand
{
    public function __construct(
        public int $customerId,
        public string $title,
        public float $amount,
        public string $stage = 'prospecting',
    ) {}

    public function toEntity(): Opportunity
    {
        return new Opportunity(
            id: null,
            customerId: $this->customerId,
            title: $this->title,
            amount: $this->amount,
            stage: $this->stage,
        );
    }
}
