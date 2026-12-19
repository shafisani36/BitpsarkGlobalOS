<?php

declare(strict_types=1);

namespace App\Modules\CRM\Infrastructure\Integrations;

use App\Modules\CRM\Domain\Customer\Entities\Customer;

final class WebhookNotifier
{
    /**
     * @return array{event: string, customer_id: int|null, email: string}
     */
    public function buildPayload(string $event, Customer $customer): array
    {
        return [
            'event' => $event,
            'customer_id' => $customer->id,
            'email' => $customer->email->value,
        ];
    }
}
