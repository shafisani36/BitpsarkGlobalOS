<?php

declare(strict_types=1);

namespace App\Modules\CRM\Infrastructure\Events;

use App\Modules\CRM\Domain\Customer\Events\CustomerCreated;
use Illuminate\Support\Facades\Log;

final class LogCustomerCreatedListener
{
    public function handle(CustomerCreated $event): void
    {
        Log::info('CRM customer created', [
            'customer_id' => $event->customerId,
            'email' => $event->email,
        ]);
    }
}
