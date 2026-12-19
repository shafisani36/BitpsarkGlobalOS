<?php

declare(strict_types=1);

namespace App\Modules\CRM\Tests\Unit;

use App\Modules\CRM\Domain\Customer\Entities\Customer;
use App\Modules\CRM\Domain\Customer\ValueObjects\CustomerStatus;
use App\Modules\CRM\Domain\Customer\ValueObjects\EmailAddress;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CustomerEntityTest extends TestCase
{
    public function test_customer_status_transitions(): void
    {
        $customer = new Customer(
            id: 1,
            name: 'Jane Doe',
            email: new EmailAddress('JANE@EXAMPLE.COM'),
            company: 'Acme',
        );

        $this->assertSame('jane@example.com', $customer->email->value);
        $this->assertSame(CustomerStatus::Active, $customer->status());

        $customer->markInactive();
        $this->assertSame(CustomerStatus::Inactive, $customer->status());
    }

    public function test_invalid_email_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new EmailAddress('not-an-email');
    }
}
