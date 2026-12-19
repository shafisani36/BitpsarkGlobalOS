<?php

declare(strict_types=1);

namespace App\Shared\Support;

use Illuminate\Support\Str;

final class RequestContext
{
    private ?string $requestId = null;

    public function setRequestId(string $requestId): void
    {
        $this->requestId = $requestId;
    }

    public function requestId(): string
    {
        return $this->requestId ??= (string) Str::uuid();
    }

    public function clear(): void
    {
        $this->requestId = null;
    }
}
