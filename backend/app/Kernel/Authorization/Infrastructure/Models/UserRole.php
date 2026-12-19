<?php

declare(strict_types=1);

namespace App\Kernel\Authorization\Infrastructure\Models;

use App\Kernel\Authorization\Domain\Enums\DataScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $user_id
 * @property int $role_id
 * @property DataScope $data_scope
 */
class UserRole extends Model
{
    protected $fillable = [
        'organization_id',
        'user_id',
        'role_id',
        'data_scope',
    ];

    protected function casts(): array
    {
        return [
            'data_scope' => DataScope::class,
        ];
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
