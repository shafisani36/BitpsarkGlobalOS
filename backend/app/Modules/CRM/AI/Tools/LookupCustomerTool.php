<?php

declare(strict_types=1);

namespace App\Modules\CRM\AI\Tools;

use App\Modules\CRM\Application\Services\CustomerService;

final class LookupCustomerTool
{
    public function __construct(
        private readonly CustomerService $service,
    ) {}

    public function name(): string
    {
        return 'crm_lookup_customers';
    }

    /**
     * @return array<int, array{id: int|null, name: string, email: string, company: string|null, status: string}>
     */
    public function execute(): array
    {
        return array_map(
            static fn ($dto) => [
                'id' => $dto->id,
                'name' => $dto->name,
                'email' => $dto->email,
                'company' => $dto->company,
                'status' => $dto->status,
            ],
            $this->service->list()
        );
    }
}
