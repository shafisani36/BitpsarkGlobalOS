<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Infrastructure\Providers;

use App\Kernel\FileManagement\Application\Services\FileAccessPolicy;
use App\Kernel\FileManagement\Domain\Contracts\FileAccessContract;
use App\Kernel\FileManagement\Domain\Contracts\FileObjectStorageContract;
use App\Kernel\FileManagement\Domain\Contracts\FileScannerContract;
use App\Kernel\FileManagement\Domain\Contracts\KeyManagementContract;
use App\Kernel\FileManagement\Infrastructure\Kms\AwsKmsKeyProvider;
use App\Kernel\FileManagement\Infrastructure\Kms\DevelopmentKeyProvider;
use App\Kernel\FileManagement\Infrastructure\Scanning\BasicSignatureFileScanner;
use App\Kernel\FileManagement\Infrastructure\Storage\S3CompatibleStorageAdapter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

final class FileManagementServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(KeyManagementContract::class, function (): KeyManagementContract {
            $provider = (string) config('file_storage.kms.provider', 'local_development');
            $keyId = (string) config('file_storage.kms.key_id', 'alias/bitspark-dev-files');

            if ($provider === 'aws_kms') {
                return new AwsKmsKeyProvider(
                    keyId: $keyId,
                    region: (string) config('file_storage.kms.region', 'us-east-1'),
                );
            }

            if ($this->app->isProduction()) {
                throw new RuntimeException('Production environment cannot use local_development KMS provider.');
            }

            $masterSecret = (string) config('file_storage.kms.local_master_key', '');
            if ($masterSecret === '') {
                $masterSecret = (string) config('app.key', '');
            }

            return new DevelopmentKeyProvider(
                keyId: $keyId,
                masterSecret: $masterSecret,
                isProduction: $this->app->isProduction(),
            );
        });

        $this->app->singleton(FileObjectStorageContract::class, function (): FileObjectStorageContract {
            $disk = (string) config('file_storage.disk', 'local');

            return new S3CompatibleStorageAdapter($disk);
        });

        $this->app->singleton(FileScannerContract::class, BasicSignatureFileScanner::class);
        $this->app->singleton(FileAccessContract::class, FileAccessPolicy::class);
    }

    public function boot(): void
    {
        if ($this->app->isProduction() && config('file_storage.kms.provider') === 'local_development') {
            throw new RuntimeException('Production environment must configure a real KMS provider (aws_kms).');
        }
    }
}
