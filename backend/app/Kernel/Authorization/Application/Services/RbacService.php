<?php

declare(strict_types=1);

namespace App\Kernel\Authorization\Application\Services;

use App\Kernel\Audit\AuditLogger;
use App\Kernel\Authorization\Domain\Enums\DataScope;
use App\Kernel\Authorization\Infrastructure\Models\Permission;
use App\Kernel\Authorization\Infrastructure\Models\Role;
use App\Kernel\Authorization\Infrastructure\Models\UserRole;
use App\Kernel\Identity\Domain\Enums\MembershipStatus;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

final class RbacService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  string[]  $permissionNames
     */
    public function createRole(int $organizationId, int $actorUserId, string $name, array $permissionNames = []): Role
    {
        $role = Role::query()->create([
            'organization_id' => $organizationId,
            'name' => $name,
            'slug' => Str::slug($name),
            'is_system' => false,
        ]);

        if ($permissionNames !== []) {
            $this->syncPermissions($role, $permissionNames, $actorUserId);
        }

        $this->audit->record('rbac.role_created', $actorUserId, 'role', (string) $role->id, [
            'organization_id' => $organizationId,
            'slug' => $role->slug,
        ]);

        return $role;
    }

    /**
     * @param  string[]  $permissionNames
     */
    public function syncPermissions(Role $role, array $permissionNames, int $actorUserId): void
    {
        $ids = [];
        foreach ($permissionNames as $permName) {
            $module = explode('.', $permName)[0] ?: 'platform';
            $perm = Permission::query()->firstOrCreate(
                ['name' => $permName],
                ['module' => $module]
            );
            $ids[] = $perm->id;
        }

        $role->permissions()->sync($ids);

        // Invalidate cached permissions for all users holding this role
        $userIds = UserRole::query()
            ->where('organization_id', $role->organization_id)
            ->where('role_id', $role->id)
            ->pluck('user_id');

        foreach ($userIds as $userId) {
            $this->invalidateUserCache($role->organization_id, (int) $userId);
        }

        $this->audit->record('rbac.role_permissions_synced', $actorUserId, 'role', (string) $role->id, [
            'permissions' => $permissionNames,
        ]);
    }

    public function assignRole(
        int $organizationId,
        int $actorUserId,
        int $targetUserId,
        int $roleId,
        DataScope $scope = DataScope::Own,
    ): UserRole {
        $role = Role::query()
            ->where('organization_id', $organizationId)
            ->findOrFail($roleId);

        $membership = OrganizationMembership::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $targetUserId)
            ->where('status', MembershipStatus::Active->value)
            ->first();

        if ($membership === null) {
            throw new RuntimeException('Cannot assign role to a user without active organization membership.');
        }

        $assignment = UserRole::query()->updateOrCreate(
            [
                'organization_id' => $organizationId,
                'user_id' => $targetUserId,
                'role_id' => $role->id,
            ],
            ['data_scope' => $scope]
        );

        $this->invalidateUserCache($organizationId, $targetUserId);

        $this->audit->record('rbac.role_assigned', $actorUserId, 'user', (string) $targetUserId, [
            'organization_id' => $organizationId,
            'role_id' => $role->id,
            'data_scope' => $scope->value,
        ]);

        return $assignment;
    }

    public function revokeRole(int $organizationId, int $actorUserId, int $targetUserId, int $roleId): void
    {
        UserRole::query()
            ->where('organization_id', $organizationId)
            ->where('user_id', $targetUserId)
            ->where('role_id', $roleId)
            ->delete();

        $this->invalidateUserCache($organizationId, $targetUserId);

        $this->audit->record('rbac.role_revoked', $actorUserId, 'user', (string) $targetUserId, [
            'organization_id' => $organizationId,
            'role_id' => $roleId,
        ]);
    }

    public function allows(int $userId, int $organizationId, string $permission, ?DataScope $requiredScope = null): bool
    {
        $membership = OrganizationMembership::query()
            ->with('organization')
            ->where('organization_id', $organizationId)
            ->where('user_id', $userId)
            ->first();

        if ($membership === null || ! $membership->status->canAccessTenant() || $membership->organization === null || ! $membership->organization->status->isOperational()) {
            return false;
        }

        if ($membership->role === 'owner') {
            return true;
        }

        $entries = $this->effectivePermissions($organizationId, $userId);
        $grantedScope = $entries[$permission] ?? null;

        if ($grantedScope === null) {
            return false;
        }

        if ($requiredScope !== null && $grantedScope->rank() < $requiredScope->rank()) {
            return false;
        }

        return true;
    }

    /**
     * @return array<string, DataScope>
     */
    private function effectivePermissions(int $organizationId, int $userId): array
    {
        $cacheKey = $this->cacheKey($organizationId, $userId);

        /** @var array<string, string> $raw */
        $raw = Cache::remember($cacheKey, 300, function () use ($organizationId, $userId): array {
            $assignments = UserRole::query()
                ->with('role.permissions')
                ->where('organization_id', $organizationId)
                ->where('user_id', $userId)
                ->get();

            $map = [];
            foreach ($assignments as $assignment) {
                $role = $assignment->role;
                if ($role === null) {
                    continue;
                }
                foreach ($role->permissions as $perm) {
                    $existing = isset($map[$perm->name]) ? DataScope::from($map[$perm->name]) : null;
                    if ($existing === null || $assignment->data_scope->rank() > $existing->rank()) {
                        $map[$perm->name] = $assignment->data_scope->value;
                    }
                }
            }

            return $map;
        });

        $resolved = [];
        foreach ($raw as $perm => $scope) {
            $resolved[$perm] = DataScope::from($scope);
        }

        return $resolved;
    }

    private function invalidateUserCache(int $organizationId, int $userId): void
    {
        Cache::forget($this->cacheKey($organizationId, $userId));
    }

    private function cacheKey(int $organizationId, int $userId): string
    {
        return "rbac:org:{$organizationId}:user:{$userId}:permissions";
    }
}
