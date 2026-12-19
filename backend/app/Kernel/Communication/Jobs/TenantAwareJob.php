<?php

declare(strict_types=1);

namespace App\Kernel\Communication\Jobs;

use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Tenancy\TenantContext;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

abstract class TenantAwareJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(
        public readonly ?int $tenantId,
    ) {}

    final public function handle(TenantContext $tenantContext): void
    {
        if ($this->tenantId !== null) {
            $org = Organization::query()->findOrFail($this->tenantId);
            $tenantContext->set($org);
        }

        try {
            $this->execute();
        } finally {
            $tenantContext->clear();
        }
    }

    abstract protected function execute(): void;
}
