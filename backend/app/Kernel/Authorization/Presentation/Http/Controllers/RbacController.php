<?php

declare(strict_types=1);

namespace App\Kernel\Authorization\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Kernel\Authorization\Application\Services\RbacService;
use App\Kernel\Authorization\Domain\Enums\DataScope;
use App\Kernel\Authorization\Infrastructure\Models\Role;
use App\Kernel\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RbacController extends Controller
{
    public function __construct(
        private readonly RbacService $rbac,
        private readonly TenantContext $tenantContext,
    ) {}

    public function listRoles(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'org.roles.view')) {
            return ApiResponse::error('FORBIDDEN', 'Permission org.roles.view is required.', 403);
        }

        $roles = Role::query()
            ->with('permissions:id,name,module')
            ->where('organization_id', $orgId)
            ->orderBy('name')
            ->get();

        return ApiResponse::success($roles);
    }

    public function createRole(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'org.roles.manage')) {
            return ApiResponse::error('FORBIDDEN', 'Permission org.roles.manage is required.', 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'max:150'],
        ]);

        $role = $this->rbac->createRole($orgId, $user->id, $validated['name'], $validated['permissions'] ?? []);

        return ApiResponse::success($role->load('permissions:id,name,module'), 201);
    }

    public function assignRole(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $orgId = (int) $this->tenantContext->id();

        if (! $this->rbac->allows($user->id, $orgId, 'org.roles.manage')) {
            return ApiResponse::error('FORBIDDEN', 'Permission org.roles.manage is required.', 403);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'integer'],
            'role_id' => ['required', 'integer'],
            'data_scope' => ['sometimes', 'in:own,assigned,team,department,organization'],
        ]);

        $assignment = $this->rbac->assignRole(
            organizationId: $orgId,
            actorUserId: $user->id,
            targetUserId: (int) $validated['user_id'],
            roleId: (int) $validated['role_id'],
            scope: DataScope::from($validated['data_scope'] ?? 'own'),
        );

        return ApiResponse::success($assignment, 201);
    }
}
