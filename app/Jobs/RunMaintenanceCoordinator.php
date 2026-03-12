<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\AiDecisionEngine;
use App\DTOs\TriageResultDTO;
use App\Enums\AgentAction;
use App\Enums\EscalationReason;
use App\Enums\WorkOrderStatus;
use App\Models\WorkOrder;
use App\Services\WorkOrder\EscalationService;
use App\Services\WorkOrder\EventLogService;
use App\Services\WorkOrder\SlaCalculationService;
use App\Services\WorkOrder\WorkOrderStateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RunMaintenanceCoordinator implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public readonly WorkOrder $workOrder,
        public readonly ?string $additionalContext = null,
    ) {}

    public function handle(
        AiDecisionEngine $engine,
        WorkOrderStateService $stateService,
        EscalationService $escalationService,
        EventLogService $eventLog,
    ): void {
        $workOrder = $this->workOrder->fresh();

        if (! $workOrder || $workOrder->status->isTerminal()) {
            return;
        }

        // Check for auto-escalation before running agent
        if ($escalationService->shouldAutoEscalate($workOrder)) {
            $reason = $escalationService->evaluate($workOrder);
            $escalationService->escalate($workOrder, $reason);

            return;
        }

        try {
            $result = $engine->triage($workOrder, $this->additionalContext);
            $this->applyResult($workOrder, $result, $stateService, $eventLog);
        } catch (\Throwable $e) {
            Log::error('Maintenance coordinator failed', [
                'work_order_id' => $workOrder->id,
                'error' => $e->getMessage(),
            ]);

            $eventLog->logAgentAction(
                workOrder: $workOrder,
                action: 'error',
                notes: 'Agent run failed: '.$e->getMessage(),
            );

            throw $e;
        }
    }

    private function applyResult(
        WorkOrder $workOrder,
        TriageResultDTO $result,
        WorkOrderStateService $stateService,
        EventLogService $eventLog,
    ): void {
        // Apply classification results to work order
        if ($result->trade) {
            $workOrder->trade = $result->trade;
        }
        if ($result->urgency) {
            $workOrder->urgency = $result->urgency;
        }
        if ($result->riskLevel) {
            $workOrder->risk_level = $result->riskLevel;
        }
        if ($result->issueType) {
            $workOrder->issue_type = $result->issueType;
        }
        if ($result->requiresAccess !== null) {
            $workOrder->requires_access = $result->requiresAccess;
        }
        $workOrder->save();

        // Recalculate SLA if urgency changed
        if ($result->urgency) {
            $slaService = app(SlaCalculationService::class);
            $workOrder->sla_due_at = $slaService->calculateDueDate($workOrder);
            $workOrder->save();
        }

        match ($result->action) {
            AgentAction::AskTenantQuestion => $this->handleAskTenant($workOrder, $result, $stateService, $eventLog),
            AgentAction::DispatchVendor => $this->handleDispatch($workOrder, $result, $stateService, $eventLog),
            AgentAction::Escalate => $this->handleEscalate($workOrder, $result, $eventLog),
            AgentAction::Close => $this->handleClose($workOrder, $result, $stateService, $eventLog),
            AgentAction::WaitForTenant, AgentAction::WaitForVendor => $this->handleWait($workOrder, $result, $eventLog),
        };
    }

    private function handleAskTenant(
        WorkOrder $workOrder,
        TriageResultDTO $result,
        WorkOrderStateService $stateService,
        EventLogService $eventLog,
    ): void {
        if ($stateService->canTransition($workOrder, WorkOrderStatus::AwaitingTenant)) {
            $stateService->transition(
                workOrder: $workOrder,
                newStatus: WorkOrderStatus::AwaitingTenant,
                actorType: 'agent',
                notes: $result->tenantMessage,
            );
        }

        $eventLog->logAgentAction(
            workOrder: $workOrder,
            action: 'ask_tenant_question',
            notes: $result->tenantMessage,
            payload: ['reason' => $result->reason],
        );
    }

    private function handleDispatch(
        WorkOrder $workOrder,
        TriageResultDTO $result,
        WorkOrderStateService $stateService,
        EventLogService $eventLog,
    ): void {
        // Transition to triaged first if still new
        if ($workOrder->status === WorkOrderStatus::New) {
            $stateService->transition(
                workOrder: $workOrder,
                newStatus: WorkOrderStatus::Triaged,
                actorType: 'agent',
                notes: $result->reason,
            );
        }

        $eventLog->logAgentAction(
            workOrder: $workOrder,
            action: 'dispatch_vendor',
            notes: $result->reason,
            payload: [
                'recommended_vendor_id' => $result->recommendedVendorId,
            ],
        );
    }

    private function handleEscalate(
        WorkOrder $workOrder,
        TriageResultDTO $result,
        EventLogService $eventLog,
    ): void {
        $escalationService = app(EscalationService::class);
        $reason = $result->escalationReason ?? EscalationReason::UnknownIssue;
        $escalationService->escalate($workOrder, $reason, $result->reason);
    }

    private function handleClose(
        WorkOrder $workOrder,
        TriageResultDTO $result,
        WorkOrderStateService $stateService,
        EventLogService $eventLog,
    ): void {
        if ($stateService->canTransition($workOrder, WorkOrderStatus::Closed)) {
            $stateService->transition(
                workOrder: $workOrder,
                newStatus: WorkOrderStatus::Closed,
                actorType: 'agent',
                notes: $result->reason,
            );
        }
    }

    private function handleWait(
        WorkOrder $workOrder,
        TriageResultDTO $result,
        EventLogService $eventLog,
    ): void {
        $eventLog->logAgentAction(
            workOrder: $workOrder,
            action: $result->action->value,
            notes: $result->reason,
        );
    }
}
