<?php

declare(strict_types=1);

namespace App\Kernel\Tenancy\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;
use App\Kernel\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ResolveTenantMiddleware
{
    public const HEADER = 'X-Organization-Id';

    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $rawOrgId = $request->header(self::HEADER);

        if ($user === null || ! is_string($rawOrgId) || ! ctype_digit($rawOrgId)) {
            return ApiResponse::error('TENANT_REQUIRED', 'A valid authenticated organization context is required.', 403);
        }

        $membership = OrganizationMembership::query()
            ->with('organization')
            ->where('organization_id', (int) $rawOrgId)
            ->where('user_id', $user->id)
            ->first();

        if ($membership === null || ! $membership->status->canAccessTenant() || $membership->organization === null) {
            return ApiResponse::error('TENANT_ACCESS_DENIED', 'You do not have active membership in this organization.', 403);
        }

        if (! $membership->organization->status->isOperational()) {
            return ApiResponse::error('ORGANIZATION_RESTRICTED', 'Organization is currently suspended or unavailable.', 403);
        }

        if (! $membership->organization->status->allowsWrites() && ! $request->isMethodSafe()) {
            return ApiResponse::error('ORGANIZATION_READ_ONLY', 'Organization is in read-only mode.', 403);
        }

        $this->tenantContext->set($membership->organization);

        try {
            return $next($request);
        } finally {
            $this->tenantContext->clear();
        }
    }
}
