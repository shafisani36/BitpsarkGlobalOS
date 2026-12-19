<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Domain\ValueObjects;

enum OrganizationModuleStatus: string
{
    case Available = 'available';
    case InstallationPending = 'installation_pending';
    case Installed = 'installed';
    case Enabling = 'enabling';
    case Enabled = 'enabled';
    case Disabling = 'disabling';
    case Disabled = 'disabled';
    case Suspended = 'suspended';
    case Uninstalling = 'uninstalling';
    case Uninstalled = 'uninstalled';
    case Failed = 'failed';

    public function isOperational(): bool
    {
        return $this === self::Enabled;
    }

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Available, self::Uninstalled => in_array($target, [self::InstallationPending, self::Installed], true),
            self::InstallationPending => in_array($target, [self::Installed, self::Failed], true),
            self::Installed, self::Disabled => in_array($target, [self::Enabling, self::Enabled, self::Uninstalling, self::Uninstalled, self::Suspended], true),
            self::Enabling => in_array($target, [self::Enabled, self::Installed, self::Failed], true),
            self::Enabled => in_array($target, [self::Disabling, self::Disabled, self::Suspended], true),
            self::Disabling => in_array($target, [self::Disabled, self::Enabled, self::Failed], true),
            self::Suspended => in_array($target, [self::Enabled, self::Disabled, self::Uninstalling], true),
            self::Uninstalling => in_array($target, [self::Uninstalled, self::Failed], true),
            self::Failed => in_array($target, [self::InstallationPending, self::Installed, self::Disabled, self::Uninstalled], true),
        };
    }
}
