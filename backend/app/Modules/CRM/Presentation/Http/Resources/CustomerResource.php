<?php

declare(strict_types=1);

namespace App\Modules\CRM\Presentation\Http\Resources;

use App\Modules\CRM\Application\Customers\DTOs\CustomerDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property CustomerDTO $resource
 */
class CustomerResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'email' => $this->resource->email,
            'company' => $this->resource->company,
            'status' => $this->resource->status,
        ];
    }
}
