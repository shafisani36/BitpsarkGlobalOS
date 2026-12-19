<?php

declare(strict_types=1);

namespace App\Modules\CRM\Interfaces\Capabilities;

interface CrmCapabilityInterface
{
    /**
     * @return string[]
     */
    public function providedCapabilities(): array;
}
