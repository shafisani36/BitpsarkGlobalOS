<?php

declare(strict_types=1);

namespace App\Kernel\Authorization\Http\Middleware;

use App\Http\Responses\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! (bool) $user->is_platform_admin) {
            return ApiResponse::error('FORBIDDEN', 'Platform administrator privileges are required.', 403);
        }

        return $next($request);
    }
}
