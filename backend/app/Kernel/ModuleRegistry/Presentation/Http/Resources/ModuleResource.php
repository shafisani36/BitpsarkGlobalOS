<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Presentation\Http\Resources;

use App\Kernel\ModuleRegistry\Application\DTOs\ModuleDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property ModuleDTO $resource
 */
class ModuleResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'name' => $this->resource->name,
            'version' => $this->resource->version,
            'status' => $this->resource->status,
            'provider_class' => $this->resource->providerClass,
            'dependencies' => $this->resource->dependencies,
            'description' => $this->resource->description,
        ];
    }
}
