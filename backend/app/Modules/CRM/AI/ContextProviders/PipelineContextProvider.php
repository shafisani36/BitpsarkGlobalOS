<?php

declare(strict_types=1);

namespace App\Modules\CRM\AI\ContextProviders;

use App\Modules\CRM\Domain\Pipeline\PipelineStage;

final class PipelineContextProvider
{
    /**
     * @return array{stages: string[]}
     */
    public function provide(): array
    {
        return [
            'stages' => PipelineStage::defaultStages(),
        ];
    }
}
