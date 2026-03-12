<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\AiDecisionEngine;
use App\DTOs\TriageResultDTO;
use App\Models\AgentRun;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\Log;

/**
 * Fallback when no AI provider credentials are configured.
 * Always escalates to a human coordinator.
 */
class NullDecisionEngine implements AiDecisionEngine
{
    public function triage(WorkOrder $workOrder, ?string $additionalContext = null): TriageResultDTO
    {
        Log::warning('No AI provider configured — auto-escalating work order', [
            'work_order_id' => $workOrder->id,
        ]);

        $responseData = [
            'action' => 'escalate',
            'reason' => 'No AI provider configured. Escalating for manual triage.',
            'issue_type' => null,
            'trade' => null,
            'urgency' => null,
            'risk_level' => null,
            'requires_access' => null,
            'tenant_message' => null,
            'recommended_vendor_id' => null,
            'escalation_reason' => 'unknown_issue',
        ];

        AgentRun::query()->create([
            'work_order_id' => $workOrder->id,
            'action' => $responseData['action'],
            'reason' => $responseData['reason'],
            'escalation_reason' => $responseData['escalation_reason'],
            'raw_response' => ['provider' => 'null', 'reason' => 'no_credentials'],
            'latency_ms' => 0,
        ]);

        $workOrder->last_agent_action_at = now();
        $workOrder->save();

        return TriageResultDTO::fromAgentResponse($responseData);
    }
}
