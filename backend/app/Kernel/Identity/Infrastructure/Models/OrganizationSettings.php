<?php

declare(strict_types=1);

namespace App\Kernel\Identity\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $timezone
 * @property string $currency
 * @property string $locale
 * @property string $date_format
 * @property string $time_format
 * @property string|null $contact_email
 * @property string|null $contact_phone
 * @property array<string, mixed>|null $address
 * @property array<string, mixed>|null $branding
 */
class OrganizationSettings extends Model
{
    protected $fillable = [
        'organization_id',
        'timezone',
        'currency',
        'locale',
        'date_format',
        'time_format',
        'contact_email',
        'contact_phone',
        'address',
        'branding',
    ];

    protected function casts(): array
    {
        return [
            'address' => 'array',
            'branding' => 'array',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
