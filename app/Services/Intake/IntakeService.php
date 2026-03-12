<?php

declare(strict_types=1);

namespace App\Services\Intake;

use App\DTOs\WorkOrderIntakeDTO;
use App\Enums\RiskLevel;
use App\Enums\Urgency;
use App\Enums\WorkOrderStatus;
use App\Events\WorkOrderSubmitted;
use App\Models\WorkOrder;
use App\Services\WorkOrder\SlaCalculationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class IntakeService
{
    public function __construct(
        private readonly SlaCalculationService $slaCalculationService,
    ) {}

    public function createWorkOrder(WorkOrderIntakeDTO $dto): WorkOrder
    {
        return DB::transaction(function () use ($dto) {
            $workOrder = new WorkOrder;
            $workOrder->property_id = $dto->propertyId;
            $workOrder->unit_id = $dto->unitId;
            $workOrder->tenant_id = $dto->tenantId;
            $workOrder->source = $dto->source;
            $workOrder->status = WorkOrderStatus::New;
            $workOrder->title = $this->normalizeTitle($dto->title);
            $workOrder->description = $this->normalizeDescription($dto->description);
            $workOrder->urgency = Urgency::Standard;
            $workOrder->risk_level = RiskLevel::Low;
            $workOrder->requires_access = $dto->requiresAccess ?? false;
            $workOrder->budget_cap_cents = $dto->budgetCapCents;
            $workOrder->metadata = $dto->metadata;
            $workOrder->sla_due_at = $this->slaCalculationService->calculateDueDate($workOrder);
            $workOrder->save();

            $workOrder->events()->create([
                'type' => 'created',
                'actor_type' => 'system',
                'new_status' => WorkOrderStatus::New->value,
                'notes' => 'Work order created via '.$dto->source->label(),
            ]);

            WorkOrderSubmitted::dispatch($workOrder);

            return $workOrder;
        });
    }

    private function normalizeTitle(string $title): string
    {
        return Str::of($title)
            ->trim()
            ->replaceMatches('/\s+/', ' ')
            ->limit(255)
            ->toString();
    }

    private function normalizeDescription(string $description): string
    {
        return Str::of($description)
            ->trim()
            ->replaceMatches('/\s+/', ' ')
            ->toString();
    }
}
