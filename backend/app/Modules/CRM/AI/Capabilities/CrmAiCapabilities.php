<?php

declare(strict_types=1);

namespace App\Modules\CRM\AI\Capabilities;

use App\Modules\CRM\Interfaces\Capabilities\CrmCapabilityInterface;

final class CrmAiCapabilities implements CrmCapabilityInterface
{
    public function providedCapabilities(): array
    {
        return [
            'crm.ai.lookup_customers',
            'crm.ai.summarize_pipeline',
        ];
    }
}
