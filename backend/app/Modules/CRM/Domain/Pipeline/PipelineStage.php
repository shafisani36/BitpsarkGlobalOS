<?php

declare(strict_types=1);

namespace App\Modules\CRM\Domain\Pipeline;

final class PipelineStage
{
    /**
     * @return string[]
     */
    public static function defaultStages(): array
    {
        return [
            'prospecting',
            'qualification',
            'proposal',
            'negotiation',
            'closed_won',
            'closed_lost',
        ];
    }
}
