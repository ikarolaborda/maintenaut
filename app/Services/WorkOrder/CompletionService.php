<?php

declare(strict_types=1);

namespace App\Services\WorkOrder;

use App\Enums\VendorAssignmentStatus;
use App\Enums\WorkOrderStatus;
use App\Events\WorkOrderCompleted;
use App\Models\Vendor;
use App\Models\WorkOrder;
use Illuminate\Support\Facades\DB;

class CompletionService
{
    public function __construct(
        private readonly WorkOrderStateService $stateService,
    ) {}

    public function markCompleted(
        WorkOrder $workOrder,
        ?string $completionNotes = null,
        ?int $costCents = null,
    ): WorkOrder {
        return DB::transaction(function () use ($workOrder, $completionNotes, $costCents) {
            $workOrder = $this->stateService->transition(
                workOrder: $workOrder,
                newStatus: WorkOrderStatus::Completed,
                actorType: 'system',
                notes: $completionNotes,
            );

            $activeAssignment = $workOrder->activeAssignment();
            if ($activeAssignment) {
                $activeAssignment->status = VendorAssignmentStatus::Completed;
                $activeAssignment->completed_at = now();
                if ($costCents !== null) {
                    $activeAssignment->cost_cents = $costCents;
                }
                $activeAssignment->save();

                $this->updateVendorStats($activeAssignment->vendor_id);
            }

            WorkOrderCompleted::dispatch($workOrder);

            return $workOrder;
        });
    }

    public function confirmAndClose(WorkOrder $workOrder, ?string $tenantFeedback = null): WorkOrder
    {
        return $this->stateService->transition(
            workOrder: $workOrder,
            newStatus: WorkOrderStatus::Closed,
            actorType: 'tenant',
            actorId: $workOrder->tenant_id,
            notes: $tenantFeedback,
        );
    }

    private function updateVendorStats(int $vendorId): void
    {
        $vendor = Vendor::find($vendorId);
        if (! $vendor) {
            return;
        }

        $vendor->total_jobs_completed = $vendor->assignments()
            ->where('status', VendorAssignmentStatus::Completed->value)
            ->count();
        $vendor->save();
    }
}
