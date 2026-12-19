<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Domain\Contracts;

use App\Kernel\FileManagement\Domain\ValueObjects\StorageObjectReference;

interface FileObjectStorageContract
{
    public function putCiphertext(StorageObjectReference $reference, string $ciphertext): void;

    public function getCiphertext(StorageObjectReference $reference): string;

    public function moveCiphertext(StorageObjectReference $from, StorageObjectReference $to): void;

    public function deleteObject(StorageObjectReference $reference): void;

    public function exists(StorageObjectReference $reference): bool;
}
