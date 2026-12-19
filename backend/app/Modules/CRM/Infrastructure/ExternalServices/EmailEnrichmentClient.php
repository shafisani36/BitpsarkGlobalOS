<?php

declare(strict_types=1);

namespace App\Modules\CRM\Infrastructure\ExternalServices;

final class EmailEnrichmentClient
{
    /**
     * @return array{domain: string, verified: bool}
     */
    public function lookup(string $email): array
    {
        $domain = substr(strrchr($email, '@') ?: '', 1);

        return [
            'domain' => $domain,
            'verified' => $domain !== '',
        ];
    }
}
