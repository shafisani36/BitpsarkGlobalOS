<?php

declare(strict_types=1);

use App\Kernel\Authorization\Application\Services\RbacService;
use App\Kernel\Authorization\Domain\Enums\DataScope;
use App\Kernel\FileManagement\Domain\Enums\FileStatus;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\FileAccessLog;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\FileVersion;
use App\Kernel\FileManagement\Infrastructure\Persistence\Models\ManagedFile;
use App\Kernel\Identity\Domain\Enums\MembershipStatus;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    config(['file_storage.disk' => 'local', 'file_storage.driver' => 'local']);
});

function createFileTestOrgUser(array $permissions = ['files.upload', 'files.read', 'files.download', 'files.share', 'files.associate', 'files.delete']): array
{
    $user = User::query()->create([
        'name' => 'File User '.Str::random(6),
        'email' => 'file-'.strtolower(Str::random(8)).'@bitspark.dev',
        'password' => bcrypt('password'),
    ]);
    $org = Organization::query()->create([
        'uuid' => (string) Str::uuid(),
        'name' => 'Org '.Str::random(6),
        'slug' => 'org-'.strtolower(Str::random(8)),
        'status' => 'active',
        'owner_user_id' => $user->id,
    ]);

    OrganizationMembership::query()->create([
        'organization_id' => $org->id,
        'user_id' => $user->id,
        'role' => 'owner',
        'status' => MembershipStatus::Active,
        'joined_at' => now(),
    ]);

    $rbac = app(RbacService::class);
    $role = $rbac->createRole($org->id, $user->id, 'File Manager', $permissions);
    $rbac->assignRole($org->id, $user->id, $user->id, $role->id, DataScope::Organization);

    return [$user, $org];
}

it('uploads encrypts scans promotes associates shares and downloads a file', function (): void {
    [$user, $org] = createFileTestOrgUser();

    $content = "BitSpark Enterprise Contract\nConfidential Terms\n";
    $upload = UploadedFile::fake()->createWithContent('contract.txt', $content);

    $uploadResponse = $this->actingAs($user)
        ->withHeaders(['X-Organization-Id' => (string) $org->id])
        ->post('/api/v1/files/upload', [
            'file' => $upload,
            'classification' => 'internal',
        ]);

    $uploadResponse->assertCreated();
    $fileId = (int) $uploadResponse->json('data.id');

    $file = ManagedFile::query()->findOrFail($fileId);
    expect($file->status)->toBe(FileStatus::Active);

    $version = FileVersion::query()->findOrFail((int) $file->current_version_id);
    expect($version->is_quarantined)->toBeFalse();
    expect($version->object_key)->toStartWith('private-files/');

    // Stored object must be encrypted, never plaintext
    $storedBytes = Storage::disk('local')->get($version->object_key);
    expect($storedBytes)->not->toContain('BitSpark Enterprise Contract');

    // Associate with CRM customer
    $this->actingAs($user)
        ->withHeaders(['X-Organization-Id' => (string) $org->id])
        ->postJson("/api/v1/files/{$fileId}/associations", [
            'module_code' => 'crm',
            'resource_type' => 'customer',
            'resource_id' => '42',
        ])
        ->assertCreated();

    // Download decrypted plaintext
    $downloadResponse = $this->actingAs($user)
        ->withHeaders(['X-Organization-Id' => (string) $org->id])
        ->get("/api/v1/files/{$fileId}/download");

    $downloadResponse->assertOk();
    expect($downloadResponse->getContent())->toBe($content);

    // Create expiring share link with max 1 download
    $shareResponse = $this->actingAs($user)
        ->withHeaders(['X-Organization-Id' => (string) $org->id])
        ->postJson("/api/v1/files/{$fileId}/shares", [
            'ttl_hours' => 4,
            'max_downloads' => 1,
        ])
        ->assertCreated();

    $token = (string) $shareResponse->json('data.token');

    $this->get("/api/v1/file-shares/{$token}")
        ->assertOk()
        ->assertContent($content);

    // Second download exceeds max_downloads=1
    $this->get("/api/v1/file-shares/{$token}")->assertForbidden();

    expect(FileAccessLog::query()->where('tenant_id', $org->id)->where('file_id', $fileId)->count())->toBeGreaterThanOrEqual(4);
});

it('blocks deletion under legal hold and soft deletes otherwise', function (): void {
    [$user, $org] = createFileTestOrgUser();

    $upload = UploadedFile::fake()->createWithContent('audit.txt', 'immutable audit evidence');
    $fileId = (int) $this->actingAs($user)
        ->withHeaders(['X-Organization-Id' => (string) $org->id])
        ->post('/api/v1/files/upload', ['file' => $upload])
        ->assertCreated()
        ->json('data.id');

    $file = ManagedFile::query()->findOrFail($fileId);
    $file->update(['legal_hold' => true]);

    $this->actingAs($user)
        ->withHeaders(['X-Organization-Id' => (string) $org->id])
        ->deleteJson("/api/v1/files/{$fileId}")
        ->assertStatus(409);

    $file->update(['legal_hold' => false]);

    $this->actingAs($user)
        ->withHeaders(['X-Organization-Id' => (string) $org->id])
        ->deleteJson("/api/v1/files/{$fileId}", ['reason' => 'No longer needed'])
        ->assertOk();

    expect(ManagedFile::query()->find($fileId))->toBeNull();
    expect(ManagedFile::withTrashed()->find($fileId))->not->toBeNull();
});
