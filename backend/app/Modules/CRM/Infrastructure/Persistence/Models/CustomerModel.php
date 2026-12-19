<?php

namespace App\Modules\CRM\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerModel extends Model
{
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
