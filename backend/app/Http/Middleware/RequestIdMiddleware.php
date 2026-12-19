<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Shared\Support\RequestContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class RequestIdMiddleware
{
    public const HEADER = 'X-Request-Id';

    public function __construct(
        private readonly RequestContext $context,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $incoming = $request->header(self::HEADER);
        $requestId = is_string($incoming) && trim($incoming) !== '' ? trim($incoming) : (string) Str::uuid();

        $this->context->setRequestId($requestId);
        Log::shareContext(['request_id' => $requestId]);

        try {
            $response = $next($request);
            $response->headers->set(self::HEADER, $requestId);

            return $response;
        } finally {
            $this->context->clear();
        }
    }
}
