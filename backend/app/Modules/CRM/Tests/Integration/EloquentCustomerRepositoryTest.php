<?php

declare(strict_types=1);

namespace App\Modules\CRM\Tests\Integration;

use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Tenancy\TenantContext;
use App\Models\User;
use App\Modules\CRM\Domain\Customer\Entities\Customer;
use App\Modules\CRM\Domain\Customer\ValueObjects\EmailAddress;
use App\Modules\CRM\Interfaces\Contracts\CustomerRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class EloquentCustomerRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_saves_and_finds_customer(): void
    {
        $user = User::create([
            'name' => 'Repo User',
            'email' => 'repo@example.com',
            'password' => Hash::make('secret-pass-123'),
        ]);

        $org = Organization::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Repo Org',
            'slug' => 'repo-org',
            'status' => 'active',
            'owner_user_id' => $user->id,
        ]);

        $this->app->make(TenantContext::class)->set($org);

        $repository = $this->app->make(CustomerRepositoryInterface::class);

        $saved = $repository->save(new Customer(
            id: null,
            name: 'John Smith',
            email: new EmailAddress('john@example.com'),
            company: 'Bitspark',
        ));

        $this->assertNotNull($saved->id);
        $this->assertNotNull($repository->findById((int) $saved->id));
    }
}
