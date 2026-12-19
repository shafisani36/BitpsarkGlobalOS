<?php

declare(strict_types=1);

namespace App\Kernel\Authorization;

use App\Kernel\Identity\Domain\Enums\MembershipStatus;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;

final class PermissionGate
{
    /**
     * Deny-by-default role permission matrix.
     *
     * @var array<string, string[]>
     */
    private const ROLE_PERMISSIONS = [
        'owner' => ['*'],
        'admin' => ['org.manage', 'modules.manage', 'crm.*', 'hr.*', 'finance.*', 'projects.*'],
        'member' => ['crm.customers.read', 'projects.read'],
        'viewer' => ['projects.read'],
    ];

    public function allows(int $userId, int $organizationId, string $permission): bool
    {
        $membership = OrganizationMembership::query()
            ->where('user_id', $userId)
            ->where('organization_id', $organizationId)
            ->first();

        if ($membership === null || $membership->status !== MembershipStatus::Active) {
            return false;
        }

        $granted = self::ROLE_PERMISSIONS[$membership->role] ?? [];

        foreach ($granted as $pattern) {
            if ($pattern === '*' || $pattern === $permission) {
                return true;
            }
            if (str_ends_with($pattern, '.*')) {
                $prefix = substr($pattern, 0, -1);
                if (str_starts_with($permission, $prefix)) {
                    return true;
                }
            }
        }

        return false;
    }
}
