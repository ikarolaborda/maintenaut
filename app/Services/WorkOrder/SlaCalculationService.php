<?php

declare(strict_types=1);

namespace App\Services\WorkOrder;

use App\Models\SlaPolicy;
use App\Models\WorkOrder;
use Carbon\CarbonImmutable;

class SlaCalculationService
{
    public function calculateDueDate(WorkOrder $workOrder): CarbonImmutable
    {
        $policy = $this->findApplicablePolicy($workOrder);

        $hours = $policy
            ? $policy->resolution_hours
            : $workOrder->urgency->slaHours();

        return CarbonImmutable::now()->addHours($hours);
    }

    public function isBreaching(WorkOrder $workOrder): bool
    {
        if (! $workOrder->sla_due_at) {
            return false;
        }

        return CarbonImmutable::now()->isAfter($workOrder->sla_due_at);
    }

    public function isApproachingBreach(WorkOrder $workOrder, int $thresholdMinutes = 60): bool
    {
        if (! $workOrder->sla_due_at) {
            return false;
        }

        $threshold = CarbonImmutable::now()->addMinutes($thresholdMinutes);

        return $threshold->isAfter($workOrder->sla_due_at)
            && ! $this->isBreaching($workOrder);
    }

    public function remainingMinutes(WorkOrder $workOrder): ?int
    {
        if (! $workOrder->sla_due_at) {
            return null;
        }

        return (int) CarbonImmutable::now()->diffInMinutes($workOrder->sla_due_at, false);
    }

    private function findApplicablePolicy(WorkOrder $workOrder): ?SlaPolicy
    {
        // Property-specific + trade-specific policy takes priority
        $query = SlaPolicy::query()
            ->where('is_active', true)
            ->where('urgency', $workOrder->urgency->value)
            ->orderByRaw('property_id IS NOT NULL DESC')
            ->orderByRaw('trade IS NOT NULL DESC');

        if ($workOrder->property_id) {
            $query->where(function ($q) use ($workOrder) {
                $q->where('property_id', $workOrder->property_id)
                    ->orWhereNull('property_id');
            });
        } else {
            $query->whereNull('property_id');
        }

        if ($workOrder->trade) {
            $query->where(function ($q) use ($workOrder) {
                $q->where('trade', $workOrder->trade->value)
                    ->orWhereNull('trade');
            });
        }

        return $query->first();
    }
}
