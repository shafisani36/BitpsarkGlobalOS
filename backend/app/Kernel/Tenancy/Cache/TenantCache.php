<?php

declare(strict_types=1);

namespace App\Kernel\Tenancy\Cache;

use App\Kernel\Tenancy\TenantContext;
use Illuminate\Contracts\Cache\Repository as CacheRepository;

final class TenantCache
{
    public function __construct(
        private readonly CacheRepository $cache,
        private readonly TenantContext $tenantContext,
    ) {}

    public function key(string $suffix): string
    {
        $tenantId = $this->tenantContext->id();
        if ($tenantId === null) {
            throw new \RuntimeException('TenantCache requires an active TenantContext.');
        }

        return "tenant:{$tenantId}:{$suffix}";
    }

    public function get(string $suffix, mixed $default = null): mixed
    {
        return $this->cache->get($this->key($suffix), $default);
    }

    public function put(string $suffix, mixed $value, int $ttlSeconds): bool
    {
        return $this->cache->put($this->key($suffix), $value, $ttlSeconds);
    }

    public function forget(string $suffix): bool
    {
        return $this->cache->forget($this->key($suffix));
    }

    public function lock(string $suffix, int $seconds = 10): \Illuminate\Contracts\Cache\Lock
    {
        return $this->cache->lock($this->key("lock:{$suffix}"), $seconds);
    }
}
