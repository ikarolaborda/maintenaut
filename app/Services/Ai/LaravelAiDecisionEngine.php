<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Ai\Agents\MaintenanceCoordinatorAgent;
use App\Contracts\AiDecisionEngine;
use App\DTOs\TriageResultDTO;
use App\Models\AgentRun;
use App\Models\WorkOrder;

class LaravelAiDecisionEngine implements AiDecisionEngine
{
    public function triage(WorkOrder $workOrder, ?string $additionalContext = null): TriageResultDTO
    {
        $startTime = microtime(true);

        $prompt = $this->buildPrompt($workOrder, $additionalContext);

        $agent = new MaintenanceCoordinatorAgent($workOrder);
        $response = $agent->forUser($workOrder->tenant)->prompt($prompt);

        $latencyMs = (int) ((microtime(true) - $startTime) * 1000);

        $responseData = [
            'action' => $response['action'],
            'reason' => $response['reason'] ?? '',
            'issue_type' => $response['issue_type'] ?? null,
            'trade' => $response['trade'] ?? null,
            'urgency' => $response['urgency'] ?? null,
            'risk_level' => $response['risk_level'] ?? null,
            'requires_access' => $response['requires_access'] ?? null,
            'tenant_message' => $response['tenant_message'] ?? null,
            'recommended_vendor_id' => $response['recommended_vendor_id'] ?? null,
            'escalation_reason' => $response['escalation_reason'] ?? null,
        ];

        $this->recordAgentRun($workOrder, $responseData, $response, $latencyMs);

        $result = TriageResultDTO::fromAgentResponse($responseData);

        $workOrder->last_agent_action_at = now();
        $workOrder->conversation_id = $response->conversationId ?? $workOrder->conversation_id;
        $workOrder->save();

        return $result;
    }

    private function buildPrompt(WorkOrder $workOrder, ?string $additionalContext): string
    {
        $prompt = "Triage this maintenance request and determine the next action.\n\n";
        $prompt .= "Title: {$workOrder->title}\n";
        $prompt .= "Description: {$workOrder->description}\n";

        if ($additionalContext) {
            $prompt .= "\nAdditional context: {$additionalContext}\n";
        }

        $prompt .= "\nAnalyze the issue, classify it, assess urgency and risk, and decide the appropriate action.";
        $prompt .= "\nUse the FindUnitHistory tool to check for recurring issues.";
        $prompt .= "\nIf dispatching, use the FindBestVendor tool to identify the best vendor.";

        return $prompt;
    }

    private function recordAgentRun(
        WorkOrder $workOrder,
        array $responseData,
        $rawResponse,
        int $latencyMs,
    ): void {
        AgentRun::query()->create([
            'work_order_id' => $workOrder->id,
            'action' => $responseData['action'],
            'reason' => $responseData['reason'],
            'issue_type' => $responseData['issue_type'],
            'trade' => $responseData['trade'],
            'urgency' => $responseData['urgency'],
            'risk_level' => $responseData['risk_level'],
            'requires_access' => $responseData['requires_access'],
            'tenant_message' => $responseData['tenant_message'],
            'recommended_vendor_id' => $responseData['recommended_vendor_id'],
            'escalation_reason' => $responseData['escalation_reason'],
            'raw_response' => method_exists($rawResponse, 'toArray') ? $rawResponse->toArray() : (array) $rawResponse,
            'latency_ms' => $latencyMs,
        ]);
    }
}
