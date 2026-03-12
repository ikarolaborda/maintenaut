<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\AiDecisionEngine;
use App\DTOs\TriageResultDTO;
use App\Models\AgentRun;
use App\Models\WorkOrder;
use IkaroLaborda\AzureOpenAI\AzureOpenAI;

class AzureResponsesDecisionEngine implements AiDecisionEngine
{
    public function triage(WorkOrder $workOrder, ?string $additionalContext = null): TriageResultDTO
    {
        $startTime = microtime(true);

        $client = AzureOpenAI::client();

        $prompt = $this->buildPrompt($workOrder, $additionalContext);

        $response = $client->chat()->create([
            'messages' => [
                ['role' => 'system', 'content' => $this->getSystemPrompt()],
                ['role' => 'user', 'content' => $prompt],
            ],
            'response_format' => ['type' => 'json_object'],
        ]);

        $latencyMs = (int) ((microtime(true) - $startTime) * 1000);

        $content = $response->toArray()['choices'][0]['message']['content'] ?? '{}';
        $parsed = json_decode($content, true) ?? [];

        AgentRun::query()->create([
            'work_order_id' => $workOrder->id,
            'action' => $parsed['action'] ?? 'escalate',
            'reason' => $parsed['reason'] ?? 'Fallback: could not parse response',
            'issue_type' => $parsed['issue_type'] ?? null,
            'trade' => $parsed['trade'] ?? null,
            'urgency' => $parsed['urgency'] ?? null,
            'risk_level' => $parsed['risk_level'] ?? null,
            'requires_access' => $parsed['requires_access'] ?? null,
            'tenant_message' => $parsed['tenant_message'] ?? null,
            'recommended_vendor_id' => $parsed['recommended_vendor_id'] ?? null,
            'escalation_reason' => $parsed['escalation_reason'] ?? null,
            'raw_response' => $response->toArray(),
            'latency_ms' => $latencyMs,
        ]);

        $workOrder->last_agent_action_at = now();
        $workOrder->save();

        return TriageResultDTO::fromAgentResponse($parsed);
    }

    private function buildPrompt(WorkOrder $workOrder, ?string $additionalContext): string
    {
        $prompt = "Triage this maintenance request:\n\n";
        $prompt .= "Title: {$workOrder->title}\n";
        $prompt .= "Description: {$workOrder->description}\n";
        $prompt .= "Property: {$workOrder->property?->name}\n";
        $prompt .= "Unit: {$workOrder->unit?->unit_number}\n";

        if ($additionalContext) {
            $prompt .= "\nAdditional context: {$additionalContext}\n";
        }

        return $prompt;
    }

    private function getSystemPrompt(): string
    {
        return <<<'PROMPT'
You are a maintenance triage agent. Respond with a JSON object containing:
- action: one of "ask_tenant_question", "dispatch_vendor", "wait_for_tenant", "wait_for_vendor", "escalate", "close"
- reason: brief explanation
- issue_type: classified issue type
- trade: one of "hvac", "plumbing", "electrical", "general"
- urgency: one of "emergency", "urgent", "standard", "low"
- risk_level: one of "critical", "high", "medium", "low"
- requires_access: boolean
- tenant_message: message for tenant if applicable
- escalation_reason: if escalating, one of "safety_concern", "legal_habitability", "budget_exceeded", "sla_breach", "vendor_no_show", "tenant_unresponsive", "recurring_issue", "human_requested", "policy_violation", "unknown_issue"

Escalate for any safety, legal, or habitability concerns. Classify accurately based on the description.
PROMPT;
    }
}
