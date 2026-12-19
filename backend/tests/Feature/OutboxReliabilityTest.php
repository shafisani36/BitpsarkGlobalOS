<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Kernel\Communication\Contracts\IntegrationEvent;
use App\Kernel\Communication\Outbox\OutboxMessage;
use App\Kernel\Communication\Outbox\OutboxRecorder;
use App\Kernel\Communication\Outbox\PublishOutboxMessageJob;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OutboxReliabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_outbox_message_rolls_back_with_failed_transaction(): void
    {
        $recorder = new OutboxRecorder();
        $event = $this->makeEvent();

        try {
            DB::transaction(function () use ($recorder, $event): void {
                $recorder->record($event);
                throw new \RuntimeException('Simulated failure');
            });
        } catch (\RuntimeException) {
            // Expected
        }

        $this->assertSame(0, OutboxMessage::query()->count());
    }

    public function test_failed_job_marks_outbox_failed_and_replay_resets_to_pending(): void
    {
        $recorder = new OutboxRecorder();
        $message = $recorder->record($this->makeEvent());

        $job = new PublishOutboxMessageJob($message->id, $message->tenant_id);
        $job->failed(new \RuntimeException('Broker down'));

        $this->assertSame('failed', $message->fresh()?->status);
        $this->assertSame('Broker down', $message->fresh()?->last_error);

        Artisan::call('outbox:replay', ['--id' => $message->id]);
        $this->assertSame('pending', $message->fresh()?->status);
        $this->assertNull($message->fresh()?->last_error);
    }

    private function makeEvent(): IntegrationEvent
    {
        return new class implements IntegrationEvent
        {
            public function eventId(): string
            {
                return (string) Str::uuid();
            }

            public function eventName(): string
            {
                return 'crm.customer.created';
            }

            public function eventVersion(): string
            {
                return 'v1';
            }

            public function tenantId(): ?int
            {
                return 1;
            }

            public function aggregateType(): string
            {
                return 'customer';
            }

            public function aggregateId(): string
            {
                return '99';
            }

            public function occurredAt(): DateTimeImmutable
            {
                return new DateTimeImmutable();
            }

            public function payload(): array
            {
                return ['id' => 99];
            }
        };
    }
}
