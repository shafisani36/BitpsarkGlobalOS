<?php

declare(strict_types=1);

namespace App\Kernel\Identity\Infrastructure\Models;

use App\Kernel\Identity\Domain\Enums\OrganizationStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string $slug
 * @property OrganizationStatus $status
 * @property int $owner_user_id
 * @property Carbon|null $archived_at
 * @property Carbon|null $deletion_scheduled_at
 */
class Organization extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'uuid',
        'name',
        'slug',
        'status',
        'owner_user_id',
        'archived_at',
        'deletion_scheduled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrganizationStatus::class,
            'archived_at' => 'datetime',
            'deletion_scheduled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /** @return HasMany<OrganizationMembership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(OrganizationMembership::class);
    }

    /** @return HasOne<OrganizationSettings, $this> */
    public function settings(): HasOne
    {
        return $this->hasOne(OrganizationSettings::class);
    }

    /** @return HasMany<OrganizationInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(OrganizationInvitation::class);
    }
}
