<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Kernel\Identity\Domain\Enums\MembershipStatus;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;
use App\Kernel\Tenancy\Http\Middleware\ResolveTenantMiddleware;
use App\Kernel\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_access_organization_without_active_membership(): void
    {
        $owner = User::create([
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        $intruder = User::create([
            'name' => 'Intruder',
            'email' => 'intruder@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        $org = Organization::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Org A',
            'slug' => 'org-a',
            'status' => 'active',
            'owner_user_id' => $owner->id,
        ]);

        OrganizationMembership::create([
            'organization_id' => $org->id,
            'user_id' => $intruder->id,
            'role' => 'member',
            'status' => MembershipStatus::Suspended,
        ]);

        $middleware = $this->app->make(ResolveTenantMiddleware::class);
        $request = Request::create('/api/v1/crm/customers', 'GET');
        $request->headers->set(ResolveTenantMiddleware::HEADER, (string) $org->id);
        $request->setUserResolver(static fn () => $intruder);

        $response = $middleware->handle($request, static fn () => response()->json(['ok' => true]));

        $this->assertSame(403, $response->getStatusCode());
        $this->assertFalse($this->app->make(TenantContext::class)->hasTenant());
    }
}
