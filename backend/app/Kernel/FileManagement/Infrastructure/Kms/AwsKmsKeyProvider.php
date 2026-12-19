<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Kms;

use App\Kernel\FileManagement\Domain\Contracts\KeyManagementContract;
use App\Kernel\FileManagement\Domain\Exceptions\DecryptionFailedException;
use App\Kernel\FileManagement\Domain\Exceptions\FileSecurityException;
use App\Kernel\FileManagement\Domain\ValueObjects\EncryptionContext;
use Aws\Kms\KmsClient;
use Throwable;

final class AwsKmsKeyProvider implements KeyManagementContract
{
    private ?KmsClient $client = null;

    public function __construct(
        private readonly string $keyId,
        private readonly string $region,
    ) {}

    public function providerName(): string
    {
        return 'aws_kms';
    }

    public function defaultKeyId(): string
    {
        return $this->keyId;
    }

    public function wrapKey(string $plaintextDek, EncryptionContext $context): string
    {
        if (strlen($plaintextDek) !== 32) {
            throw new FileSecurityException('Data encryption key must be exactly 32 bytes.');
        }

        try {
            $result = $this->client()->encrypt([
                'KeyId' => $context->kmsKeyId,
                'Plaintext' => $plaintextDek,
                'EncryptionContext' => [
                    'tenant_id' => (string) $context->tenantId,
                    'file_id' => (string) $context->fileId,
                    'version_number' => (string) $context->versionNumber,
                ],
            ]);

            $blob = (string) $result->get('CiphertextBlob');
            if ($blob === '') {
                throw new FileSecurityException('AWS KMS returned an empty ciphertext blob.');
            }

            return base64_encode($blob);
        } catch (Throwable $e) {
            throw new FileSecurityException('AWS KMS wrapKey failed: '.$e->getMessage(), 0, $e);
        }
    }

    public function unwrapKey(string $encryptedDek, EncryptionContext $context): string
    {
        $blob = base64_decode($encryptedDek, true);
        if ($blob === false || $blob === '') {
            throw new DecryptionFailedException('Invalid base64 AWS KMS wrapped DEK.');
        }

        try {
            $result = $this->client()->decrypt([
                'CiphertextBlob' => $blob,
                'EncryptionContext' => [
                    'tenant_id' => (string) $context->tenantId,
                    'file_id' => (string) $context->fileId,
                    'version_number' => (string) $context->versionNumber,
                ],
            ]);

            $plaintext = (string) $result->get('Plaintext');
            if (strlen($plaintext) !== 32) {
                throw new DecryptionFailedException('AWS KMS returned invalid DEK length.');
            }

            return $plaintext;
        } catch (DecryptionFailedException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new DecryptionFailedException('AWS KMS unwrapKey failed: '.$e->getMessage(), 0, $e);
        }
    }

    private function client(): KmsClient
    {
        if ($this->client === null) {
            $this->client = new KmsClient([
                'version' => 'latest',
                'region' => $this->region,
            ]);
        }

        return $this->client;
    }
}
