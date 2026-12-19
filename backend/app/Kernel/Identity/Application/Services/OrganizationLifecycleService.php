<?php

declare(strict_types=1);

namespace App\Kernel\Identity\Application\Services;

use App\Kernel\Audit\AuditLogger;
use App\Kernel\Authorization\Domain\Enums\DataScope;
use App\Kernel\Authorization\Infrastructure\Models\Role;
use App\Kernel\Authorization\Infrastructure\Models\UserRole;
use App\Kernel\Identity\Domain\Enums\MembershipStatus;
use App\Kernel\Identity\Domain\Enums\OrganizationStatus;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Identity\Infrastructure\Models\OrganizationInvitation;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;
use App\Kernel\Identity\Infrastructure\Models\OrganizationSettings;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

final class OrganizationLifecycleService
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $settings
     */
    public function onboard(User $owner, string $name, ?string $slug = null, array $settings = []): Organization
    {
        return DB::transaction(function () use ($owner, $name, $slug, $settings): Organization {
            $org = Organization::create([
                'uuid' => (string) Str::uuid(),
                'name' => $name,
                'slug' => $slug ?? Str::slug($name).'-'.Str::lower(Str::random(4)),
                'status' => OrganizationStatus::Active,
                'owner_user_id' => $owner->id,
            ]);

            OrganizationMembership::create([
                'organization_id' => $org->id,
                'user_id' => $owner->id,
                'role' => 'owner',
                'status' => MembershipStatus::Active,
                'joined_at' => now(),
            ]);

            OrganizationSettings::create([
                'organization_id' => $org->id,
                'timezone' => is_string($settings['timezone'] ?? null) ? $settings['timezone'] : 'UTC',
                'currency' => is_string($settings['currency'] ?? null) ? $settings['currency'] : 'USD',
                'locale' => is_string($settings['locale'] ?? null) ? $settings['locale'] : 'en',
                'date_format' => is_string($settings['date_format'] ?? null) ? $settings['date_format'] : 'Y-m-d',
                'time_format' => is_string($settings['time_format'] ?? null) ? $settings['time_format'] : 'H:i',
            ]);

            $ownerRole = Role::query()->create([
                'organization_id' => $org->id,
                'name' => 'Organization Owner',
                'slug' => 'owner',
                'is_system' => true,
                'description' => 'Full organization access',
            ]);

            UserRole::query()->create([
                'organization_id' => $org->id,
                'user_id' => $owner->id,
                'role_id' => $ownerRole->id,
                'data_scope' => DataScope::Organization->value,
            ]);

            $this->audit->record('organization.onboarded', $owner->id, 'organization', (string) $org->id, [
                'slug' => $org->slug,
            ]);

            return $org;
        });
    }

    public function transitionStatus(Organization $organization, OrganizationStatus $target, int $actorUserId): Organization
    {
        if (! $organization->status->canTransitionTo($target)) {
            throw new InvalidArgumentException("Invalid organization transition from {$organization->status->value} to {$target->value}.");
        }

        $previous = $organization->status->value;
        $updates = ['status' => $target];

        if ($target === OrganizationStatus::DeletionPending) {
            $updates['deletion_scheduled_at'] = now()->addDays(30);
        } elseif ($target === OrganizationStatus::Active) {
            $updates['archived_at'] = null;
            $updates['deletion_scheduled_at'] = null;
        }

        $organization->forceFill($updates)->save();

        $this->audit->record('organization.status_changed', $actorUserId, 'organization', (string) $organization->id, [
            'from' => $previous,
            'to' => $target->value,
        ]);

        return $organization;
    }

    public function transferOwnership(Organization $organization, int $currentOwnerId, int $newOwnerUserId): Organization
    {
        if ($organization->owner_user_id !== $currentOwnerId) {
            throw new RuntimeException('Only the current organization owner can transfer ownership.');
        }

        return DB::transaction(function () use ($organization, $currentOwnerId, $newOwnerUserId): Organization {
            $newMembership = OrganizationMembership::query()
                ->where('organization_id', $organization->id)
                ->where('user_id', $newOwnerUserId)
                ->where('status', MembershipStatus::Active->value)
                ->first();

            if ($newMembership === null) {
                throw new RuntimeException('Target user must be an active member of the organization.');
            }

            $newMembership->update(['role' => 'owner']);
            OrganizationMembership::query()
                ->where('organization_id', $organization->id)
                ->where('user_id', $currentOwnerId)
                ->update(['role' => 'admin']);

            $organization->forceFill(['owner_user_id' => $newOwnerUserId])->save();

            $this->audit->record('organization.ownership_transferred', $currentOwnerId, 'organization', (string) $organization->id, [
                'new_owner_user_id' => $newOwnerUserId,
            ]);

            return $organization;
        });
    }

    /**
     * @return array{invitation: OrganizationInvitation, plain_token: string}
     */
    public function invite(Organization $organization, int $inviterId, string $email, string $roleSlug = 'member', int $ttlHours = 72): array
    {
        $plainToken = Str::random(48);

        $invitation = OrganizationInvitation::query()->updateOrCreate(
            ['organization_id' => $organization->id, 'email' => strtolower(trim($email))],
            [
                'invited_by_user_id' => $inviterId,
                'role_slug' => $roleSlug,
                'token_hash' => hash('sha256', $plainToken),
                'status' => 'pending',
                'expires_at' => now()->addHours($ttlHours),
                'accepted_at' => null,
            ]
        );

        $this->audit->record('organization.member_invited', $inviterId, 'organization', (string) $organization->id, [
            'email' => $invitation->email,
            'role_slug' => $roleSlug,
        ]);

        return ['invitation' => $invitation, 'plain_token' => $plainToken];
    }

    public function acceptInvitation(string $plainToken, User $user): OrganizationMembership
    {
        $tokenHash = hash('sha256', $plainToken);

        return DB::transaction(function () use ($tokenHash, $user): OrganizationMembership {
            /** @var OrganizationInvitation|null $invitation */
            $invitation = OrganizationInvitation::query()
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if ($invitation === null || $invitation->status !== 'pending') {
                throw new RuntimeException('Invitation is invalid or already used.');
            }

            if ($invitation->isExpired()) {
                $invitation->update(['status' => 'expired']);
                throw new RuntimeException('Invitation has expired.');
            }

            if (strtolower($user->email) !== strtolower($invitation->email)) {
                throw new RuntimeException('Invitation email does not match authenticated user.');
            }

            $membership = OrganizationMembership::query()->updateOrCreate(
                ['organization_id' => $invitation->organization_id, 'user_id' => $user->id],
                [
                    'role' => $invitation->role_slug,
                    'status' => MembershipStatus::Active,
                    'invited_at' => $invitation->created_at,
                    'joined_at' => now(),
                ]
            );

            $invitation->update([
                'status' => 'accepted',
                'accepted_at' => now(),
            ]);

            $this->audit->record('organization.invitation_accepted', $user->id, 'organization', (string) $invitation->organization_id);

            return $membership;
        });
    }
}
