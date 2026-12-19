<?php

declare(strict_types=1);

namespace App\Kernel\Tenancy\Storage;

use App\Kernel\Tenancy\TenantContext;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

final class TenantStorage
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly string $disk = 's3',
    ) {}

    public function path(string $relativePath): string
    {
        $tenantId = $this->tenantContext->id();
        if ($tenantId === null) {
            throw new \RuntimeException('TenantStorage requires an active TenantContext.');
        }

        if (str_contains($relativePath, "\0")) {
            throw new InvalidArgumentException('Null byte detected in tenant storage path.');
        }

        $decoded = urldecode($relativePath);
        if (str_contains($decoded, '..') || str_contains($relativePath, '..')) {
            throw new InvalidArgumentException('Directory traversal is not permitted in tenant storage.');
        }

        if (preg_match('/^(\/|\\\\|[a-zA-Z]:)/', $relativePath) === 1) {
            throw new InvalidArgumentException('Absolute paths are not permitted in tenant storage.');
        }

        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if ($clean === '') {
            throw new InvalidArgumentException('Tenant storage path cannot be empty.');
        }

        return "tenants/{$tenantId}/{$clean}";
    }

    public function put(string $relativePath, string $contents): bool
    {
        return Storage::disk($this->disk)->put($this->path($relativePath), $contents);
    }

    public function get(string $relativePath): ?string
    {
        return Storage::disk($this->disk)->get($this->path($relativePath));
    }

    public function exists(string $relativePath): bool
    {
        return Storage::disk($this->disk)->exists($this->path($relativePath));
    }

    public function delete(string $relativePath): bool
    {
        return Storage::disk($this->disk)->delete($this->path($relativePath));
    }
}
