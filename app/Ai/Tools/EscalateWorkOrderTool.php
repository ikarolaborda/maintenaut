<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Enums\EscalationReason;
use App\Models\WorkOrder;
use App\Services\WorkOrder\EscalationService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class EscalateWorkOrderTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Escalate a work order to a human coordinator. Use when safety, legal, budget, or SLA concerns require human judgment.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'work_order_id' => $schema->string()
                ->description('The work order UUID to escalate')
                ->required(),
            'reason' => $schema->string()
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
                ->description('The reason for escalation')
                ->required(),
            'notes' => $schema->string()
                ->description('Additional context for the human coordinator'),
        ];
    }

    public function handle(Request $request): Stringable|string
    {
        $workOrderId = $request->get('work_order_id');
        $reason = EscalationReason::from($request->get('reason'));
        $notes = $request->get('notes');

        $workOrder = WorkOrder::find($workOrderId);
        if (! $workOrder) {
            return 'Work order not found.';
        }

        $escalationService = app(EscalationService::class);
        $escalationService->escalate($workOrder, $reason, $notes);

        return "Work order {$workOrder->id} escalated. Reason: {$reason->label()}. A human coordinator will review this case.";
    }
}
