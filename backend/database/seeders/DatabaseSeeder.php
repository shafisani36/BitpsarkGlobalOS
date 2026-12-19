<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@bitspark.dev'],
            [
                'name' => 'Bitspark Admin',
                'password' => Hash::make('password'),
            ]
        );

        Project::query()->firstOrCreate(
            ['slug' => 'core-platform'],
            [
                'name' => 'Core Platform',
                'description' => 'Primary Bitspark platform workspace.',
                'status' => 'active',
            ]
        );
    }
}
