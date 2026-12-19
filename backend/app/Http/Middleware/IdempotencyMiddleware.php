<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Kernel\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

final class IdempotencyMiddleware
{
    public const HEADER = 'Idempotency-Key';

    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        $key = $request->header(self::HEADER);
        if (! is_string($key) || trim($key) === '') {
            return $next($request);
        }

        $userId = $request->user() !== null ? $request->user()->id : 'guest';
        $tenantId = $this->tenantContext->id() ?? 'global';
        $payloadHash = hash('sha256', (string) $request->getContent());
        $cacheKey = 'idempotency:'.sha1("{$tenantId}:{$userId}:{$request->path()}:{$key}");

        $lock = Cache::lock("{$cacheKey}:lock", 10);
        if (! $lock->get()) {
            return ApiResponse::error('CONCURRENT_IDEMPOTENT_REQUEST', 'A request with this idempotency key is currently in progress.', 409);
        }

        try {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && isset($cached['body'], $cached['status'], $cached['payload_hash'])) {
                if (! hash_equals((string) $cached['payload_hash'], $payloadHash)) {
                    return ApiResponse::error('IDEMPOTENCY_PAYLOAD_MISMATCH', 'Idempotency-Key was reused with a different request payload.', 409);
                }

                return response($cached['body'], (int) $cached['status'], [
                    'Content-Type' => 'application/json',
                    'X-Idempotent-Replay' => 'true',
                ]);
            }

            $response = $next($request);

            if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                Cache::put($cacheKey, [
                    'status' => $response->getStatusCode(),
                    'body' => $response->getContent(),
                    'payload_hash' => $payloadHash,
                ], 86400);
            }

            return $response;
        } finally {
            $lock->release();
        }
    }
}
