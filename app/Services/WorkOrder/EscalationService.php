<?php

declare(strict_types=1);

namespace App\Services\WorkOrder;

use App\Enums\EscalationReason;
use App\Enums\RiskLevel;
use App\Enums\WorkOrderStatus;
use App\Models\WorkOrder;

class EscalationService
{
    public function __construct(
        private readonly WorkOrderStateService $stateService,
        private readonly SlaCalculationService $slaService,
    ) {}

    public function evaluate(WorkOrder $workOrder): ?EscalationReason
    {
        if ($workOrder->risk_level === RiskLevel::Critical) {
            return EscalationReason::SafetyConcern;
        }

        if ($workOrder->risk_level === RiskLevel::High) {
            return EscalationReason::LegalHabitability;
        }

        if ($this->slaService->isBreaching($workOrder)) {
            return EscalationReason::SlaBreach;
        }

        if ($this->hasVendorNoShow($workOrder)) {
            return EscalationReason::VendorNoShow;
        }

        if ($this->isBudgetExceeded($workOrder)) {
            return EscalationReason::BudgetExceeded;
        }

        return null;
    }

    public function escalate(
        WorkOrder $workOrder,
        EscalationReason $reason,
        ?string $notes = null,
    ): WorkOrder {
        $workOrder = $this->stateService->transition(
            workOrder: $workOrder,
            newStatus: WorkOrderStatus::Escalated,
            actorType: 'agent',
            notes: $notes ?? $reason->label(),
            payload: ['escalation_reason' => $reason->value],
        );

        return $workOrder;
    }

    public function shouldAutoEscalate(WorkOrder $workOrder): bool
    {
        $reason = $this->evaluate($workOrder);

        return $reason !== null && $reason->isAutoEscalation();
    }

    private function hasVendorNoShow(WorkOrder $workOrder): bool
    {
        return $workOrder->assignments()
            ->where('status', 'no_show')
            ->exists();
    }

    private function isBudgetExceeded(WorkOrder $workOrder): bool
    {
        if (! $workOrder->budget_cap_cents) {
            return false;
        }

        $totalInvoiced = $workOrder->invoices()->sum('amount_cents');

        return $totalInvoiced > $workOrder->budget_cap_cents;
    }
}
