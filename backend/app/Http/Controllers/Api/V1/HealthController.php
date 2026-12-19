<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return $this->ready();
    }

    public function live(): JsonResponse
    {
        return ApiResponse::success([
            'status' => 'ok',
            'service' => 'bitspark-backend',
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function ready(): JsonResponse
    {
        $dbHealthy = true;
        $redisHealthy = true;

        try {
            DB::connection()->getPdo();
        } catch (\Throwable) {
            $dbHealthy = false;
        }

        if (config('cache.default') === 'redis' || config('queue.default') === 'redis') {
            try {
                Redis::connection()->ping();
            } catch (\Throwable) {
                $redisHealthy = false;
            }
        }

        $ready = $dbHealthy && $redisHealthy;

        return ApiResponse::success([
            'status' => $ready ? 'ok' : 'degraded',
            'service' => 'bitspark-backend',
            'checks' => [
                'database' => $dbHealthy ? 'up' : 'down',
                'redis' => $redisHealthy ? 'up' : 'down',
            ],
            'timestamp' => now()->toIso8601String(),
        ], $ready ? 200 : 503);
    }
}
