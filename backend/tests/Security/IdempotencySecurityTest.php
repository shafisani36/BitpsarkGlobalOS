<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Http\Middleware\IdempotencyMiddleware;
use App\Kernel\Tenancy\TenantContext;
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
}
