<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Tenancy\Cache\TenantCache;
use App\Kernel\Tenancy\Storage\TenantStorage;
use App\Kernel\Tenancy\TenantContext;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Tests\TestCase;

class StorageAndCacheIsolationTest extends TestCase
{
    public function test_tenant_cache_and_locks_are_isolated_per_tenant(): void
    {
        $context = new TenantContext();
        $cache = new TenantCache(Cache::store('array'), $context);

        $orgA = new Organization(['name' => 'Org A']);
        $orgA->id = 101;
        $context->set($orgA);
        $cache->put('secret', 'alpha', 60);
        $this->assertSame('alpha', $cache->get('secret'));
        $this->assertSame('tenant:101:lock:job', $cache->key('lock:job'));

        $orgB = new Organization(['name' => 'Org B']);
        $orgB->id = 202;
        $context->set($orgB);
        $this->assertNull($cache->get('secret'));
        $this->assertSame('tenant:202:lock:job', $cache->key('lock:job'));
    }

    public function test_tenant_storage_blocks_traversal_null_bytes_and_absolute_paths(): void
    {
        $context = new TenantContext();
        $org = new Organization(['name' => 'Org A']);
        $org->id = 101;
        $context->set($org);

        $storage = new TenantStorage($context, 'local');
        $this->assertSame('tenants/101/docs/report.pdf', $storage->path('docs/report.pdf'));

        foreach (['../other.txt', '%2e%2e/other.txt', '/etc/passwd', 'C:\\Windows\\win.ini', "file\0.txt"] as $badPath) {
            try {
                $storage->path($badPath);
                $this->fail("Expected InvalidArgumentException for path: {$badPath}");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
