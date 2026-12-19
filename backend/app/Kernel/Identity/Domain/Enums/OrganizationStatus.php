<?php

declare(strict_types=1);

namespace App\Kernel\Identity\Domain\Enums;

enum OrganizationStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
    case ReadOnly = 'read_only';
    case DeletionPending = 'deletion_pending';
    case Deleted = 'deleted';

    public function isOperational(): bool
    {
        return $this === self::Active || $this === self::ReadOnly;
    }

    public function allowsWrites(): bool
    {
        return $this === self::Active;
    }

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Pending => in_array($target, [self::Active, self::Deleted], true),
            self::Active => in_array($target, [self::Suspended, self::ReadOnly, self::DeletionPending], true),
            self::Suspended => in_array($target, [self::Active, self::ReadOnly, self::DeletionPending], true),
            self::ReadOnly => in_array($target, [self::Active, self::Suspended, self::DeletionPending], true),
            self::DeletionPending => in_array($target, [self::Active, self::Deleted], true),
            self::Deleted => false,
        };
    }
}
