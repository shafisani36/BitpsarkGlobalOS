<?php

declare(strict_types=1);

namespace App\Modules\CRM\Domain\Lead;

final class Lead
{
    public function __construct(
        public readonly ?int $id,
        public string $name,
        public string $email,
        public string $source = 'web',
        public bool $qualified = false,
    ) {}

    public function qualify(): void
    {
        $this->qualified = true;
    }
}
