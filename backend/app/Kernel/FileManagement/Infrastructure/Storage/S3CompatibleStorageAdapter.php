<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Storage;

use App\Kernel\FileManagement\Domain\Contracts\FileObjectStorageContract;
use App\Kernel\FileManagement\Domain\Exceptions\FileSecurityException;
use App\Kernel\FileManagement\Domain\ValueObjects\StorageObjectReference;
use Illuminate\Support\Facades\Storage;

final class S3CompatibleStorageAdapter implements FileObjectStorageContract
{
    public function __construct(
        private readonly string $diskName,
    ) {}

    public function putCiphertext(StorageObjectReference $reference, string $ciphertext): void
    {
        $key = $this->validateKey($reference->objectKey);

        $written = Storage::disk($this->diskName)->put($key, $ciphertext, [
            'visibility' => 'private',
        ]);

        if (! $written) {
            throw new FileSecurityException('Failed to write encrypted object to storage.');
        }
    }

    public function getCiphertext(StorageObjectReference $reference): string
    {
        $key = $this->validateKey($reference->objectKey);
        $disk = Storage::disk($this->diskName);

        if (! $disk->exists($key)) {
            throw new FileSecurityException('Encrypted object not found in storage.');
        }

        $content = $disk->get($key);
        if (! is_string($content)) {
            throw new FileSecurityException('Failed to read encrypted object from storage.');
        }

        return $content;
    }

    public function moveCiphertext(StorageObjectReference $from, StorageObjectReference $to): void
    {
        $fromKey = $this->validateKey($from->objectKey);
        $toKey = $this->validateKey($to->objectKey);
        $disk = Storage::disk($this->diskName);

        if (! $disk->exists($fromKey)) {
            throw new FileSecurityException('Source quarantine object does not exist.');
        }

        if (! $disk->move($fromKey, $toKey)) {
            throw new FileSecurityException('Failed to promote object from quarantine.');
        }
    }

    public function deleteObject(StorageObjectReference $reference): void
    {
        $key = $this->validateKey($reference->objectKey);
        $disk = Storage::disk($this->diskName);

        if ($disk->exists($key)) {
            $disk->delete($key);
        }
    }

    public function exists(StorageObjectReference $reference): bool
    {
        $key = $this->validateKey($reference->objectKey);

        return Storage::disk($this->diskName)->exists($key);
    }

    private function validateKey(string $objectKey): string
    {
        if (
            $objectKey === ''
            || str_contains($objectKey, "\0")
            || str_contains($objectKey, '..')
            || str_starts_with($objectKey, '/')
            || preg_match('/^[a-zA-Z]:/', $objectKey) === 1
        ) {
            throw new FileSecurityException('Unsafe object storage key rejected.');
        }

        return $objectKey;
    }
}
