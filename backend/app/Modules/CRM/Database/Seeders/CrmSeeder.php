<?php

declare(strict_types=1);

namespace App\Modules\CRM\Database\Seeders;

use App\Modules\CRM\Infrastructure\Persistence\Models\CustomerModel;
use Illuminate\Database\Seeder;

class CrmSeeder extends Seeder
{
    public function run(): void
    {
        CustomerModel::query()->firstOrCreate(
            ['email' => 'contact@acme.test'],
            [
                'name' => 'Acme Corp',
                'company' => 'Acme Corporation',
                'status' => 'active',
            ]
        );
    }
}
