<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Kernel\Audit\AuditLog;
use App\Kernel\Audit\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_audit_logger_redacts_secrets_and_is_immutable(): void
    {
        $logger = $this->app->make(AuditLogger::class);

        $entry = $logger->record('auth.login_failed', null, 'user', '1', [
            'password' => 'super-secret',
            'email' => 'user@example.com',
        ]);

        $this->assertSame('[REDACTED]', $entry->metadata['password']);
        $this->assertSame('user@example.com', $entry->metadata['email']);

        $this->expectException(RuntimeException::class);
        AuditLog::query()->findOrFail($entry->id)->update(['event' => 'tampered']);
    }
}
