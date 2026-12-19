<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Kernel\Authorization\Application\Services\RbacService;
use App\Kernel\Entitlement\Application\Services\EntitlementService;
use App\Kernel\Subscription\Application\Services\SubscriptionLifecycleService;
use App\Kernel\Subscription\Application\Services\UsageMeteringService;
use App\Kernel\Subscription\Domain\Enums\SubscriptionStatus;
use App\Kernel\Subscription\Infrastructure\Models\Plan;
use App\Kernel\Subscription\Infrastructure\Models\Subscription;
use App\Kernel\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrganizationBillingController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly EntitlementService $entitlements,
        private readonly SubscriptionLifecycleService $lifecycle,
        private readonly UsageMeteringService $usage,
        private readonly RbacService $rbac,
    ) {}

    public function plans(): JsonResponse
    {
        $plans = Plan::query()
            ->with(['versions' => fn ($q) => $q->where('is_published', true)->with('entitlements')])
            ->where('is_active', true)
            ->get();

        return ApiResponse::success($plans);
    }

    public function current(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'org.billing.view')) {
            return ApiResponse::error('FORBIDDEN', 'Permission org.billing.view is required.', 403);
        }

        $subscription = Subscription::query()
            ->with('planVersion.plan')
            ->where('organization_id', $orgId)
            ->first();

        return ApiResponse::success([
            'subscription' => $subscription,
            'entitlements' => $this->entitlements->getEffectiveEntitlements($orgId),
        ]);
    }

    public function usage(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'org.billing.view')) {
            return ApiResponse::error('FORBIDDEN', 'Permission org.billing.view is required.', 403);
        }

        return ApiResponse::success([
            'ai_tokens' => [
                'used' => $this->usage->currentUsage($orgId, 'ai_tokens'),
                'limit' => $this->entitlements->getLimit($orgId, 'limit.ai_tokens_monthly'),
            ],
            'employees' => [
                'used' => $this->usage->currentUsage($orgId, 'employees'),
                'limit' => $this->entitlements->getLimit($orgId, 'limit.employees'),
            ],
        ]);
    }

    public function cancel(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'org.billing.manage')) {
            return ApiResponse::error('FORBIDDEN', 'Permission org.billing.manage is required.', 403);
        }

        $subscription = Subscription::query()->where('organization_id', $orgId)->firstOrFail();
        $updated = $this->lifecycle->transitionStatus($subscription, SubscriptionStatus::Canceled, $user->id, 'Requested by organization');

        return ApiResponse::success($updated);
    }
}
