<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\TriageResultDTO;
use App\Models\WorkOrder;

interface AiDecisionEngine
{
    public function triage(WorkOrder $workOrder, ?string $additionalContext = null): TriageResultDTO;
}
