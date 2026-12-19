<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Kernel\Communication\Inbox\InboxGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OutboxAndInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_inbox_guard_deduplicates_identical_event_ids(): void
    {
        $guard = new InboxGuard();
        $eventId = (string) Str::uuid();
        $count = 0;

        $first = $guard->processOnce($eventId, 'crm.customer_sync', function () use (&$count): void {
            $count++;
        });
        $second = $guard->processOnce($eventId, 'crm.customer_sync', function () use (&$count): void {
            $count++;
        });

        $this->assertTrue($first);
        $this->assertFalse($second);
        $this->assertSame(1, $count);
    }
}
