<?php

declare(strict_types=1);

namespace App\Modules\CRM\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property string $email
 * @property string|null $company
 * @property string $status
 */
class CustomerModel extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $table = 'crm_customers';

    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'company',
        'status',
    ];
}
