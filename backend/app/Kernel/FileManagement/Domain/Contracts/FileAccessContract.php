<?php

declare(strict_types=1);

namespace App\Kernel\FileManagement\Domain\Contracts;

use App\Kernel\FileManagement\Domain\Enums\FileAction;

interface FileAccessContract
{
    public function authorize(int $userId, int $tenantId, int $fileId, FileAction $action, bool $isAiActor = false): void;
}
