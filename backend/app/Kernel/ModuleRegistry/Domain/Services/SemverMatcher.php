<?php

declare(strict_types=1);

namespace App\Kernel\ModuleRegistry\Domain\Services;

final class SemverMatcher
{
    public static function satisfies(string $version, string $constraint): bool
    {
        $constraint = trim($constraint);
        if ($constraint === '' || $constraint === '*') {
            return true;
        }

        if (str_starts_with($constraint, '^')) {
            $base = substr($constraint, 1);
            $parts = explode('.', $base);
            $major = (int) $parts[0];
            $nextMajor = ($major + 1).'.0.0';

            return version_compare($version, $base, '>=') && version_compare($version, $nextMajor, '<');
        }

        foreach (preg_split('/\s+/', $constraint) ?: [] as $part) {
            if (preg_match('/^(>=|<=|>|<|=)?(.+)$/', $part, $m) !== 1) {
                return false;
            }
            $op = $m[1] !== '' ? $m[1] : '==';
            $target = $m[2];
            if (! version_compare($version, $target, $op)) {
                return false;
            }
        }

        return true;
    }
}
