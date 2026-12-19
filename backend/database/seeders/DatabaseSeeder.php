<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Kernel\Identity\Domain\Enums\MembershipStatus;
use App\Kernel\Identity\Infrastructure\Models\Organization;
use App\Kernel\Identity\Infrastructure\Models\OrganizationMembership;
use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleRecord;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@bitspark.dev'],
            [
                'name' => 'Bitspark Admin',
                'password' => Hash::make('password'),
                'is_platform_admin' => true,
            ]
        );

        $org = Organization::query()->firstOrCreate(
            ['slug' => 'bitspark-core'],
            [
                'uuid' => (string) Str::uuid(),
                'name' => 'Bitspark Core',
                'status' => 'active',
                'owner_user_id' => $admin->id,
            ]
        );

        OrganizationMembership::query()->firstOrCreate(
            [
                'organization_id' => $org->id,
                'user_id' => $admin->id,
            ],
            [
                'role' => 'owner',
                'status' => MembershipStatus::Active,
                'joined_at' => now(),
            ]
        );

        foreach (['core', 'crm', 'hr', 'finance'] as $module) {
            ModuleRecord::query()->firstOrCreate(
                ['name' => $module],
                [
                    'version' => '1.0.0',
                    'status' => 'enabled',
                ]
            );
        }

        Project::query()->firstOrCreate(
            [
                'tenant_id' => $org->id,
                'slug' => 'core-platform',
            ],
            [
                'name' => 'Core Platform',
                'description' => 'Primary Bitspark platform workspace.',
                'status' => 'active',
            ]
        );
    }
}
