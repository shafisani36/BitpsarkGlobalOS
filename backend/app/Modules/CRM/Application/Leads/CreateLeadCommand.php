<?php

declare(strict_types=1);

namespace App\Modules\CRM\Application\Leads;

use App\Modules\CRM\Domain\Lead\Lead;

final readonly class CreateLeadCommand
{
    public function __construct(
        public string $name,
        public string $email,
        public string $source = 'web',
    ) {}

    public function toEntity(): Lead
    {
        return new Lead(
            id: null,
            name: $this->name,
            email: $this->email,
            source: $this->source,
        );
    }
}
