<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Http\Middleware\IdempotencyMiddleware;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class IdempotencySecurityTest extends TestCase
{
    public function test_replays_identical_request_and_rejects_payload_mismatch(): void
    {
        Cache::flush();
        $middleware = new IdempotencyMiddleware(new TenantContext());

        $req1 = Request::create('/api/v1/projects', 'POST', [], [], [], [], json_encode(['name' => 'Alpha']) ?: '');
        $req1->headers->set(IdempotencyMiddleware::HEADER, 'key-123');

        $calls = 0;
        $res1 = $middleware->handle($req1, function () use (&$calls) {
            $calls++;

            return response()->json(['created' => true], 201);
        });
        $this->assertSame(201, $res1->getStatusCode());

        // Identical payload replays without calling handler again
        $req2 = Request::create('/api/v1/projects', 'POST', [], [], [], [], json_encode(['name' => 'Alpha']) ?: '');
        $req2->headers->set(IdempotencyMiddleware::HEADER, 'key-123');
        $res2 = $middleware->handle($req2, function () use (&$calls) {
            $calls++;

            return response()->json(['created' => true], 201);
        });
        $this->assertSame(201, $res2->getStatusCode());
        $this->assertSame('true', $res2->headers->get('X-Idempotent-Replay'));
        $this->assertSame(1, $calls);

        // Different payload with same key returns 409 Conflict
        $req3 = Request::create('/api/v1/projects', 'POST', [], [], [], [], json_encode(['name' => 'Beta']) ?: '');
        $req3->headers->set(IdempotencyMiddleware::HEADER, 'key-123');
        $res3 = $middleware->handle($req3, fn () => response()->json(['created' => true], 201));
        $this->assertSame(409, $res3->getStatusCode());
    }

    public function test_idempotency_is_isolated_by_tenant_and_user(): void
    {
        Cache::flush();
        $context = new TenantContext();
        $middleware = new IdempotencyMiddleware($context);

        $orgA = new Organization(['name' => 'Org A']);
        $orgA->id = 1;
        $orgB = new Organization(['name' => 'Org B']);
        $orgB->id = 2;

        $user1 = new User(['name' => 'U1']);
        $user1->id = 10;
        $user2 = new User(['name' => 'U2']);
        $user2->id = 20;

        $executions = 0;

        $context->set($orgA);
        $r1 = Request::create('/api/v1/projects', 'POST', [], [], [], [], '{"name":"X"}');
        $r1->headers->set(IdempotencyMiddleware::HEADER, 'shared-key');
        $r1->setUserResolver(static fn () => $user1);
        $middleware->handle($r1, function () use (&$executions) {
            $executions++;

            return response()->json(['ok' => 1], 201);
        });

        // Different tenant with same key executes independently
        $context->set($orgB);
        $r2 = Request::create('/api/v1/projects', 'POST', [], [], [], [], '{"name":"X"}');
        $r2->headers->set(IdempotencyMiddleware::HEADER, 'shared-key');
        $r2->setUserResolver(static fn () => $user1);
        $middleware->handle($r2, function () use (&$executions) {
            $executions++;

            return response()->json(['ok' => 2], 201);
        });

        // Different user in same tenant with same key executes independently
        $r3 = Request::create('/api/v1/projects', 'POST', [], [], [], [], '{"name":"X"}');
        $r3->headers->set(IdempotencyMiddleware::HEADER, 'shared-key');
        $r3->setUserResolver(static fn () => $user2);
        $middleware->handle($r3, function () use (&$executions) {
            $executions++;

            return response()->json(['ok' => 3], 201);
        });

        $this->assertSame(3, $executions);
    }
}
