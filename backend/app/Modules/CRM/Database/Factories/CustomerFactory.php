<?php

declare(strict_types=1);

namespace App\Modules\CRM\Database\Factories;

use App\Modules\CRM\Infrastructure\Persistence\Models\CustomerModel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerModel>
 */
class CustomerFactory extends Factory
{
    protected $model = CustomerModel::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'company' => fake()->company(),
            'status' => 'active',
        ];
    }
}
