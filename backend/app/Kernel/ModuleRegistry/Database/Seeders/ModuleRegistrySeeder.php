<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Database\Seeders;

use App\Kernel\ModuleRegistry\Infrastructure\Persistence\Models\ModuleRecord;
use Illuminate\Database\Seeder;

class ModuleRegistrySeeder extends Seeder
{
    public function run(): void
    {
        ModuleRecord::query()->firstOrCreate(
            ['name' => 'core'],
            [
                'version' => '1.0.0',
                'status' => 'enabled',
                'provider_class' => null,
                'dependencies' => [],
                'description' => 'Core Bitspark platform module.',
            ]
        );
    }
}
