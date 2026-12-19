<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Domain\Enums;

enum SubscriptionStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case GracePeriod = 'grace_period';
    case Suspended = 'suspended';
    case Canceled = 'canceled';
    case Expired = 'expired';

    public function grantsAccess(): bool
    {
        return match ($this) {
            self::Trialing, self::Active, self::PastDue, self::GracePeriod => true,
            self::Suspended, self::Canceled, self::Expired => false,
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Trialing => in_array($target, [self::Active, self::PastDue, self::GracePeriod, self::Canceled, self::Expired], true),
            self::Active => in_array($target, [self::PastDue, self::GracePeriod, self::Suspended, self::Canceled, self::Expired], true),
            self::PastDue => in_array($target, [self::Active, self::GracePeriod, self::Suspended, self::Canceled, self::Expired], true),
            self::GracePeriod => in_array($target, [self::Active, self::Suspended, self::Canceled, self::Expired], true),
            self::Suspended => in_array($target, [self::Active, self::Canceled, self::Expired], true),
            self::Canceled => in_array($target, [self::Active, self::Expired], true),
            self::Expired => in_array($target, [self::Active], true),
        };
    }
}
