<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Kernel\Entitlement\Application\Services\EntitlementService;
use App\Kernel\Subscription\Infrastructure\Models\BillingEvent;
use App\Kernel\Subscription\Infrastructure\Models\Plan;
use App\Kernel\Subscription\Infrastructure\Models\PlanEntitlement;
use App\Kernel\Subscription\Infrastructure\Models\PlanVersion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlatformBillingController extends Controller
{
    public function __construct(
        private readonly EntitlementService $entitlements,
    ) {}

    public function createPlan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64', 'unique:plans,code'],
            'name' => ['required', 'string', 'max:120'],
            'price_minor' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'trial_days' => ['sometimes', 'integer', 'min:0', 'max:90'],
            'entitlements' => ['sometimes', 'array'],
        ]);

        $plan = DB::transaction(function () use ($validated): Plan {
            $plan = Plan::create([
                'code' => $validated['code'],
                'name' => $validated['name'],
                'is_active' => true,
            ]);

            $version = PlanVersion::create([
                'plan_id' => $plan->id,
                'version' => 1,
                'billing_interval' => 'monthly',
                'price_minor' => (int) $validated['price_minor'],
                'currency' => strtoupper($validated['currency']),
                'trial_days' => (int) ($validated['trial_days'] ?? 14),
                'is_published' => true,
            ]);

            foreach ($validated['entitlements'] ?? [] as $item) {
                if (is_array($item) && isset($item['capability'], $item['type'], $item['value'])) {
                    PlanEntitlement::create([
                        'plan_version_id' => $version->id,
                        'capability' => (string) $item['capability'],
                        'type' => (string) $item['type'],
                        'value' => (string) $item['value'],
                    ]);
                }
            }

            return $plan->load('versions.entitlements');
        });

        return ApiResponse::success($plan, 201);
    }

    public function setOverride(Request $request, int $organizationId): JsonResponse
    {
        $validated = $request->validate([
            'capability' => ['required', 'string', 'max:120'],
            'type' => ['required', 'in:boolean,integer'],
            'value' => ['required', 'string', 'max:120'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $admin */
        $admin = $request->user();

        $override = $this->entitlements->setOverride(
            organizationId: $organizationId,
            platformAdminUserId: $admin->id,
            capability: $validated['capability'],
            type: $validated['type'],
            value: $validated['value'],
            reason: $validated['reason'] ?? null,
        );

        return ApiResponse::success($override, 201);
    }

    public function listBillingEvents(): JsonResponse
    {
        return ApiResponse::paginated(
            BillingEvent::query()->latest()->paginate(20)
        );
    }
}
