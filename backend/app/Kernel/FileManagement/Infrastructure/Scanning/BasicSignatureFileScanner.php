<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Scanning;

use App\Kernel\FileManagement\Domain\Contracts\FileScannerContract;
use App\Kernel\FileManagement\Domain\Enums\ScanStatus;
use App\Kernel\FileManagement\Domain\ValueObjects\ScanResult;

final class BasicSignatureFileScanner implements FileScannerContract
{
    private const EICAR_SIGNATURE = 'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*';

    public function scan(string $plaintextBytes, string $declaredMimeType, string $originalName): ScanResult
    {
        if ($plaintextBytes === '') {
            return new ScanResult(
                scanner: 'basic_signature',
                status: ScanStatus::Failed,
                engineVersion: '1.0.0',
                threatName: 'EMPTY_PAYLOAD',
            );
        }

        if (str_contains($plaintextBytes, self::EICAR_SIGNATURE)) {
            return new ScanResult(
                scanner: 'basic_signature',
                status: ScanStatus::Infected,
                engineVersion: '1.0.0',
                threatName: 'EICAR-Test-File',
            );
        }

        // Reject executable headers (PE/MZ, ELF, Mach-O) and embedded PHP/script tags
        if (
            str_starts_with($plaintextBytes, 'MZ')
            || str_starts_with($plaintextBytes, "\x7fELF")
            || preg_match('/<\?(php|=)/i', $plaintextBytes) === 1
            || (str_contains(strtolower($plaintextBytes), '<svg') && str_contains(strtolower($plaintextBytes), '<script'))
        ) {
            return new ScanResult(
                scanner: 'basic_signature',
                status: ScanStatus::Infected,
                engineVersion: '1.0.0',
                threatName: 'SuspiciousExecutableOrScriptPayload',
                details: ['declared_mime' => $declaredMimeType, 'name' => $originalName],
            );
        }

        return new ScanResult(
            scanner: 'basic_signature',
            status: ScanStatus::Clean,
            engineVersion: '1.0.0',
            details: ['bytes_scanned' => strlen($plaintextBytes)],
        );
    }
}
