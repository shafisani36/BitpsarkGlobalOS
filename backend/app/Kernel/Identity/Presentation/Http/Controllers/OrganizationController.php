<?php

declare(strict_types=1);

namespace App\Kernel\Identity\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Kernel\Identity\Application\Services\OrganizationLifecycleService;
use App\Kernel\Identity\Domain\Enums\MembershipStatus;
use App\Kernel\Identity\Domain\Enums\OrganizationStatus;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;
use App\Kernel\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class OrganizationController extends Controller
{
    public function __construct(
        private readonly OrganizationLifecycleService $lifecycle,
        private readonly TenantContext $tenantContext,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $organizations = Organization::query()
            ->whereHas('memberships', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->where('status', MembershipStatus::Active->value);
            })
            ->orderBy('name')
            ->get(['id', 'uuid', 'name', 'slug', 'status']);

        return ApiResponse::success($organizations);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:organizations,slug'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'currency' => ['nullable', 'string', 'size:3'],
            'locale' => ['nullable', 'string', 'max:16'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $organization = $this->lifecycle->onboard(
            owner: $user,
            name: $validated['name'],
            slug: $validated['slug'] ?? null,
            settings: $validated,
        );

        return ApiResponse::success([
            'id' => $organization->id,
            'uuid' => $organization->uuid,
            'name' => $organization->name,
            'slug' => $organization->slug,
            'status' => $organization->status->value,
        ], 201);
    }

    public function switchOrganization(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'integer'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $membership = OrganizationMembership::query()
            ->with('organization')
            ->where('organization_id', $validated['organization_id'])
            ->where('user_id', $user->id)
            ->first();

        if ($membership === null || ! $membership->status->canAccessTenant() || $membership->organization === null || ! $membership->organization->status->isOperational()) {
            return ApiResponse::error('TENANT_ACCESS_DENIED', 'Cannot switch to this organization.', 403);
        }

        $this->tenantContext->set($membership->organization);

        return ApiResponse::success([
            'active_organization_id' => $membership->organization->id,
            'name' => $membership->organization->name,
            'status' => $membership->organization->status->value,
        ]);
    }

    public function updateStatus(Request $request, int $organizationId): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $org = Organization::query()->findOrFail($organizationId);

        if ($org->owner_user_id !== $user->id && ! (bool) $user->is_platform_admin) {
            return ApiResponse::error('FORBIDDEN', 'Only organization owner or platform admin can change organization status.', 403);
        }

        try {
            $updated = $this->lifecycle->transitionStatus($org, OrganizationStatus::from($validated['status']), $user->id);

            return ApiResponse::success([
                'id' => $updated->id,
                'status' => $updated->status->value,
            ]);
        } catch (InvalidArgumentException|\ValueError $e) {
            return ApiResponse::error('INVALID_STATUS_TRANSITION', $e->getMessage(), 422);
        }
    }

    public function invite(Request $request, int $organizationId): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'role_slug' => ['nullable', 'string', 'max:64'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $org = Organization::query()->findOrFail($organizationId);

        $membership = OrganizationMembership::query()
            ->where('organization_id', $org->id)
            ->where('user_id', $user->id)
            ->where('status', MembershipStatus::Active->value)
            ->first();

        if ($membership === null || ! in_array($membership->role, ['owner', 'admin'], true)) {
            return ApiResponse::error('FORBIDDEN', 'Organization admin or owner privileges required to invite members.', 403);
        }

        $result = $this->lifecycle->invite($org, $user->id, $validated['email'], $validated['role_slug'] ?? 'member');

        return ApiResponse::success([
            'invitation_id' => $result['invitation']->id,
            'email' => $result['invitation']->email,
            'expires_at' => $result['invitation']->expires_at->toIso8601String(),
        ], 201);
    }

    public function acceptInvitation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
        ]);

        /** @var User $user */
        $user = $request->user();

        try {
            $membership = $this->lifecycle->acceptInvitation($validated['token'], $user);

            return ApiResponse::success([
                'organization_id' => $membership->organization_id,
                'role' => $membership->role,
                'status' => $membership->status->value,
            ]);
        } catch (RuntimeException $e) {
            return ApiResponse::error('INVITATION_ERROR', $e->getMessage(), 422);
        }
    }
}
