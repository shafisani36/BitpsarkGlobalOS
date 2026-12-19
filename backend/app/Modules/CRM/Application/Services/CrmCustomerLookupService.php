<?php

declare(strict_types=1);

namespace App\Modules\CRM\Application\Services;

use App\Kernel\Entitlement\Application\Services\EntitlementService;
use App\Modules\CRM\Infrastructure\Persistence\Models\CustomerModel;
use App\Modules\CRM\Interfaces\Contracts\CustomerLookupContract;
use App\Modules\CRM\Interfaces\Contracts\CustomerSummaryDTO;
use RuntimeException;

final class CrmCustomerLookupService implements CustomerLookupContract
{
    public function __construct(
        private readonly EntitlementService $entitlements,
    ) {}

    public function findForOrganization(int $organizationId, int $customerId): ?CustomerSummaryDTO
    {
        if (! $this->entitlements->hasModule($organizationId, 'crm')) {
            throw new RuntimeException("Organization [{$organizationId}] is not entitled to CRM.");
        }

        $record = CustomerModel::query()
            ->where('tenant_id', $organizationId)
            ->where('id', $customerId)
            ->first();

        if ($record === null) {
            return null;
        }

        return new CustomerSummaryDTO(
            id: $record->id,
            organizationId: $record->tenant_id,
            name: $record->name,
            email: $record->email,
            company: $record->company,
        );
    }
}
