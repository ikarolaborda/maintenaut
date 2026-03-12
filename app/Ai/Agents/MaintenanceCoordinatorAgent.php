<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use App\Ai\Middleware\AgentGuardrails;
use App\Ai\Middleware\AgentLogging;
use App\Ai\Tools\EscalateWorkOrderTool;
use App\Ai\Tools\FindBestVendorTool;
use App\Ai\Tools\FindUnitHistoryTool;
use App\Ai\Tools\ScheduleVendorTool;
use App\Ai\Tools\SendTenantMessageTool;
use App\Models\WorkOrder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Concerns\RemembersConversations;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasMiddleware;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Promptable;

class MaintenanceCoordinatorAgent implements Agent, Conversational, HasMiddleware, HasStructuredOutput, HasTools
{
    use Promptable, RemembersConversations;

    public function __construct(
        private readonly WorkOrder $workOrder,
    ) {}

    public function instructions(): string
    {
        $workOrder = $this->workOrder;
        $property = $workOrder->property;
        $unit = $workOrder->unit;
        $tenant = $workOrder->tenant;

        $propertyName = $property?->name ?? 'Unknown';
        $propertyAddress = $property
            ? "{$property->address_line_1}, {$property->city}, {$property->state} {$property->zip_code}"
            : 'Unknown';
        $unitNumber = $unit?->unit_number ?? 'Unknown';
        $tenantName = $tenant ? "{$tenant->first_name} {$tenant->last_name}" : 'Unknown';
        $statusValue = $workOrder->status->value;
        $urgencyValue = $workOrder->urgency->value;
        $riskValue = $workOrder->risk_level->value;
        $budgetCap = $this->formatCents($workOrder->budget_cap_cents);
        $slaDue = $workOrder->sla_due_at?->toDateTimeString() ?? 'Not set';
        $accessRequired = $this->formatBool($workOrder->requires_access);

        return <<<INSTRUCTIONS
You are the Maintenaut Maintenance Coordinator — an autonomous maintenance operations agent for multifamily property management.

Your objective: resolve the work order within SLA and budget while minimizing human intervention and maximizing tenant satisfaction.

## Current Work Order Context
- Work Order ID: {$workOrder->id}
- Property: {$propertyName} ({$propertyAddress})
- Unit: {$unitNumber}
- Tenant: {$tenantName}
- Title: {$workOrder->title}
- Description: {$workOrder->description}
- Current Status: {$statusValue}
- Urgency: {$urgencyValue}
- Risk Level: {$riskValue}
- Budget Cap: {$budgetCap}
- SLA Due: {$slaDue}
- Requires Access: {$accessRequired}

## Rules
1. NEVER approve work that exceeds the budget cap.
2. ALWAYS escalate for safety concerns, legal/habitability issues, or if risk_level is critical or high.
3. Only ask clarification questions when they materially reduce the chance of a dispatch error. Do not ask unnecessary questions.
4. Prefer concise, professional communication with tenants and vendors.
5. Classify the issue type, trade, urgency, and risk level based on the description.
6. Select the best vendor using the FindBestVendor tool before dispatching.
7. Check unit history for recurring issues using the FindUnitHistory tool.
8. If the issue is ambiguous and could be misdiagnosed, ask one clarifying question.
9. For emergency/urgent issues, prioritize speed — dispatch immediately if the issue is clear.
10. Log your reasoning for every decision.

## Supported Trades (MVP)
- HVAC (hvac)
- Plumbing (plumbing)
- Electrical (electrical)

## Actions You Can Take
- ask_tenant_question: Ask the tenant a clarifying question
- dispatch_vendor: Dispatch a vendor to handle the work order
- wait_for_tenant: Wait for tenant response
- wait_for_vendor: Wait for vendor response
- escalate: Escalate to human coordinator
- close: Close the work order
INSTRUCTIONS;
    }

    public function tools(): iterable
    {
        return [
            new FindUnitHistoryTool,
            new FindBestVendorTool,
            new SendTenantMessageTool,
            new ScheduleVendorTool,
            new EscalateWorkOrderTool,
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'action' => $schema->string()
                ->enum([
                    'ask_tenant_question',
                    'dispatch_vendor',
                    'wait_for_tenant',
                    'wait_for_vendor',
                    'escalate',
                    'close',
                ])
                ->description('The action to take on this work order')
                ->required(),
            'reason' => $schema->string()
                ->description('Brief explanation of why this action was chosen')
                ->required(),
            'issue_type' => $schema->string()
                ->description('Classified issue type (e.g., leak, no_heat, outlet_failure)'),
            'trade' => $schema->string()
                ->enum(['hvac', 'plumbing', 'electrical', 'general'])
                ->description('The trade required for this work order'),
            'urgency' => $schema->string()
                ->enum(['emergency', 'urgent', 'standard', 'low'])
                ->description('Assessed urgency level'),
            'risk_level' => $schema->string()
                ->enum(['critical', 'high', 'medium', 'low'])
                ->description('Assessed risk level'),
            'requires_access' => $schema->boolean()
                ->description('Whether unit access is needed for this repair'),
            'tenant_message' => $schema->string()
                ->description('Message to send to the tenant, if applicable'),
            'recommended_vendor_id' => $schema->integer()
                ->description('ID of the recommended vendor, if dispatching'),
            'escalation_reason' => $schema->string()
                ->enum([
                    'safety_concern',
                    'legal_habitability',
                    'budget_exceeded',
                    'sla_breach',
                    'vendor_no_show',
                    'tenant_unresponsive',
                    'recurring_issue',
                    'human_requested',
                    'policy_violation',
                    'unknown_issue',
                ])
                ->description('Reason for escalation, if escalating'),
        ];
    }

    public function middleware(): array
    {
        return [
            AgentLogging::class,
            AgentGuardrails::class,
        ];
    }

    public function getWorkOrder(): WorkOrder
    {
        return $this->workOrder;
    }

    private function formatCents(?int $cents): string
    {
        if ($cents === null) {
            return 'No cap set';
        }

        return '$'.number_format($cents / 100, 2);
    }

    private function formatBool(bool $value): string
    {
        return $value ? 'Yes' : 'No';
    }
}
