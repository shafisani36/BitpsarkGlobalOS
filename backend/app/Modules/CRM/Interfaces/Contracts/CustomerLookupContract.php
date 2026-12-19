<?php

declare(strict_types=1);

namespace App\Modules\CRM\Interfaces\Contracts;

interface CustomerLookupContract
{
    public function findForOrganization(int $organizationId, int $customerId): ?CustomerSummaryDTO;
}
