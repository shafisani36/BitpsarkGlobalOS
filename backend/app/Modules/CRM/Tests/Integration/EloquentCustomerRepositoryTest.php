<?php

namespace App\Modules\CRM\Tests\Integration;

use App\Modules\CRM\Domain\Customer\Entities\Customer;
use App\Modules\CRM\Domain\Customer\ValueObjects\EmailAddress;
use App\Modules\CRM\Interfaces\Contracts\CustomerRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EloquentCustomerRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_saves_and_finds_customer(): void
    {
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
