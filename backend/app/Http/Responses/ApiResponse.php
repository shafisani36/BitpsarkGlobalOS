<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Shared\Support\RequestContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

final class ApiResponse
{
    public static function success(mixed $data = null, int $status = 200, array $meta = []): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => array_merge([
                'request_id' => app(RequestContext::class)->requestId(),
            ], $meta),
        ], $status);
    }

    public static function paginated(LengthAwarePaginator $paginator, mixed $items = null): JsonResponse
    {
        return self::success($items ?? $paginator->items(), 200, [
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }

    public static function error(string $code, string $message, int $status = 400, array $details = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => (object) $details,
            ],
            'meta' => [
                'request_id' => app(RequestContext::class)->requestId(),
            ],
        ], $status);
    }
}
